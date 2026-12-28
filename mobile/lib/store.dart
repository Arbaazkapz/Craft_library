import 'dart:convert';
import 'dart:io';

import 'package:crypto/crypto.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'package:path_provider/path_provider.dart';
import 'package:sqflite/sqflite.dart';

import 'connection.dart';

export 'connection.dart';

const endpoint = String.fromEnvironment(
  'API',
  defaultValue: kReleaseMode ? '' : 'http://10.0.2.2:8000/api/v1',
);

/// development, staging or production. Comes from mobile/config.
const environment = String.fromEnvironment(
  'ENVIRONMENT',
  defaultValue: kReleaseMode ? 'production' : 'staging',
);

J blank(int id, String title) => {
  'version_id': id,
  'title': title,
  'serial': 0,
  'saved': false,
  'downloaded': false,
  'cursor': 0,
  'done': <int>[],
  'counters': <String, dynamic>{},
  'dirty': false,
};
void finishStep(J row, int count) {
  final done = row['done'] as List;
  if (!done.contains(row['cursor'])) done.add(row['cursor']);
  if (done.length < count) {
    row['cursor'] = List.generate(
      count,
      (i) => (row['cursor'] + i + 1) % count,
    ).firstWhere((i) => !done.contains(i));
  }
}

void startOver(J row) {
  row['cursor'] = 0;
  row['done'] = <int>[];
  row['counters'] = <String, dynamic>{};
  row['complete'] = false;
}

J payload(J row) => {
  for (final key in [
    'serial',
    'saved',
    'downloaded',
    'cursor',
    'done',
    'counters',
  ])
    key: row[key],
};
bool validBytes(List<int> bytes, String digest) =>
    sha256.convert(bytes).toString() == digest;

bool canRead(Map p) => p['state'] == 'active' && p['available'] != false;

class Store {
  Store({this.base = endpoint});

  static const vault = FlutterSecureStorage();

  /// Public catalogue copies share the entries table under their own owner, so
  /// no database upgrade is needed and signing out does not touch them.
  static const shelf = 'catalogue';
  static const crafts = 0, newest = -1;
  static const freshFor = Duration(days: 7);
  static const keepRecent = 20;

  final String base;
  Duration patience = const Duration(seconds: 120);
  Duration pause = const Duration(seconds: 1);
  late Database db;
  late Directory root;
  J? session;
  J settings = {};
  Map<int, J> rows = {};
  List history = [];
  bool syncing = false;
  String get uid => session?['id']?.toString() ?? 'guest';
  Future<void> init() async {
    if (kReleaseMode && !endpoint.startsWith('https://')) {
      throw Failure(0, 'A secure API is required.');
    }
    session = await savedSession();
    await openLocal(await getApplicationSupportDirectory());
  }

  /// An unreadable sign-in must not stop the app from opening. The learner
  /// continues as a guest and signs in again. Local projects are not touched.
  Future<J?> savedSession() async {
    try {
      final value = jsonDecode(await vault.read(key: 'session') ?? 'null');
      return value is J && value['token'] is String ? value : null;
    } catch (_) {
      return null;
    }
  }

  Future<void> openLocal(Directory directory) async {
    root = directory;
    await for (final entry in root.list(followLinks: false)) {
      if (entry is File &&
          RegExp(
            r'^(guest|[0-9]+)_[0-9]+(_[a-f0-9]+)?[.](jpg|pdf)[.][0-9]+[.]part$',
          ).hasMatch(entry.uri.pathSegments.last)) {
        await entry.delete();
      }
    }
    db = await openDatabase(
      '${root.path}/studio.db',
      version: 1,
      onCreate: (db, _) async {
        await db.execute(
          'CREATE TABLE entries(owner TEXT, id INTEGER, body TEXT, PRIMARY KEY(owner,id))',
        );
      },
    );
    await load();
  }

  Future<void> load() async {
    rows = {};
    settings = {};
    history = [];
    for (final item in await db.query(
      'entries',
      where: 'owner=?',
      whereArgs: [uid],
    )) {
      final id = item['id'] as int;
      final value = jsonDecode(item['body'] as String);
      if (id == 0) {
        settings = value;
      } else if (id == -1) {
        history = value;
      } else {
        rows[id] = value;
      }
    }
  }

  Future<void> write(int id, dynamic data) => db.insert('entries', {
    'owner': uid,
    'id': id,
    'body': jsonEncode(data),
  }, conflictAlgorithm: ConflictAlgorithm.replace);
  Future<void> update(J row) async {
    rows[row['version_id']] = row;
    row['dirty'] = true;
    await write(row['version_id'], row);
  }

  Future<J> request(String route, [String method = 'GET', J? body]) async {
    final current = session;
    final req = http.Request(method, Uri.parse('$base/$route'))
      ..followRedirects = false;
    req.headers.addAll({
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (session != null) 'Authorization': 'Bearer ${session!['token']}',
    });
    if (body != null) req.body = jsonEncode(body);
    final res = await http.Response.fromStream(
      await req.send().timeout(const Duration(seconds: 18)),
    ).timeout(const Duration(seconds: 25));
    if (!identical(session, current)) throw Failure(401, 'Account changed.');
    if (res.statusCode == 401 &&
        current != null &&
        !route.startsWith('auth/')) {
      session = null;
      await vault.delete(key: 'session');
      await load();
    }
    if (res.statusCode >= 300) {
      throw Failure(res.statusCode, switch (res.statusCode) {
        401 => 'Sign in again or check your credentials.',
        403 =>
          route == 'auth/login'
              ? 'Verify your email before signing in.'
              : 'Access denied. Check your permissions.',
        404 => 'This version is unavailable.',
        409 => 'Progress changed on another device. Review the conflict in My projects.',
        422 => 'Check the fields and try again.',
        429 => 'Too many requests. Please wait a minute.',
        503 when route.startsWith('auth/') =>
          'Email accounts are not available on this server yet. You can browse as a guest.',
        _ => 'Service unavailable. Try again later.',
      }, refusal(res.statusCode, res.bodyBytes));
    }
    if (res.bodyBytes.isEmpty) return {};
    final data = jsonDecode(utf8.decode(res.bodyBytes));
    if (data is! J) throw const FormatException('Unexpected answer');
    return data;
  }

  /// Reads from the library and waits while the server wakes up.
  Future<J> read(
    String route, {
    bool Function()? wanted,
    void Function()? onWait,
    Duration? limit,
  }) => untilAwake(
    () => request(route),
    wanted: wanted ?? () => true,
    onWait: onWait ?? () {},
    limit: limit ?? patience,
    pause: pause,
  );

  /// Keeps a copy for offline use. A full phone must not stop browsing, so
  /// errors are ignored here and in [shelved].
  Future<void> shelve(int id, J data, {DateTime? at}) async {
    try {
      await db.insert('entries', {
        'owner': shelf,
        'id': id,
        'body': jsonEncode({
          'at': (at ?? DateTime.now()).millisecondsSinceEpoch,
          'data': data,
        }),
      }, conflictAlgorithm: ConflictAlgorithm.replace);
      // Replacing a row gives it a new rowid, so the highest are the latest.
      await db.delete(
        'entries',
        where:
            'owner=? AND id>0 AND id NOT IN (SELECT id FROM entries WHERE owner=? AND id>0 ORDER BY rowid DESC LIMIT $keepRecent)',
        whereArgs: [shelf, shelf],
      );
    } catch (_) {}
  }

  Future<Saved?> shelved(int id) async {
    try {
      final found = await db.query(
        'entries',
        where: 'owner=? AND id=?',
        whereArgs: [shelf, id],
      );
      if (found.isEmpty) return null;
      final body = jsonDecode(found.first['body'] as String);
      final at = DateTime.fromMillisecondsSinceEpoch(body['at']);
      final age = DateTime.now().difference(at);
      if (age <= freshFor && age >= const Duration(days: -1)) {
        return Saved(body['data'], at);
      }
      await unshelve(id);
    } catch (_) {}
    return null;
  }

  Future<void> unshelve(int id) async {
    try {
      await db.delete(
        'entries',
        where: 'owner=? AND id=?',
        whereArgs: [shelf, id],
      );
    } catch (_) {}
  }

  Future<void> authenticate(String mode, String email, String password) async {
    final result = await request('auth/$mode', 'POST', {
      'email': email.trim(),
      'password': password,
    });
    if (mode == 'register') return;
    session = {...result, 'email': email.trim()};
    await vault.write(key: 'session', value: jsonEncode(session));
    await load();
  }

  Future<void> purgeOwner() async {
    final owner = uid;
    if (owner == 'guest') return;
    await db.delete('entries', where: 'owner=?', whereArgs: [owner]);
    await for (final file in root.list(followLinks: false)) {
      if (file is File && file.uri.pathSegments.last.startsWith('${owner}_')) {
        await file.delete();
      }
    }
    rows.clear();
    history = [];
    settings = {};
  }

  Future<void> logout({String? password}) async {
    if (password != null) {
      await request('me', 'DELETE', {'password': password});
      await purgeOwner();
    } else {
      try {
        await request('logout', 'POST');
      } catch (_) {
        /* local logout remains available offline */
      }
    }
    await vault.delete(key: 'session');
    session = null;
    await load();
  }

  Future<void> sync() async {
    if (session == null || syncing) return;
    syncing = true;
    final owner = uid;
    try {
      final remote = (await request('library'))['data'] as List;
      if (uid != owner) return;
      for (final x in remote) {
        final id = x['version_id'];
        final local = rows[id];
        if (local?['dirty'] == true) continue;
        final row = {
          ...blank(id, 'Project #$id'),
          ...?local,
          ...Map<String, dynamic>.from(x),
          'downloaded': local?['downloaded'] ?? false,
          'saved': x['saved'] == true || x['saved'] == 1,
        };
        if (row['counters'] is List) row['counters'] = <String, dynamic>{};
        if (local == null && x['title'] == null) {
          try {
            row['title'] = (await request('projects/$id'))['title'];
          } catch (_) {
            continue;
          }
        }
        if (owner != uid) return;
        if (rows[id]?['dirty'] == true) continue;
        row['started'] =
            row['done'].isNotEmpty ||
            row['cursor'] > 0 ||
            row['started'] == true;
        row['complete'] =
            x['total'] != null && row['done'].length == x['total'];
        rows[id] = row;
        await write(id, row);
      }
      for (final row in rows.values.toList()) {
        if (owner != uid) return;
        if (row['dirty'] != true) continue;
        final data = jsonDecode(jsonEncode(payload(row)));
        final id = row['version_id'];
        try {
          final reply = await request('library/$id', 'PUT', data);
          if (owner != uid) return;
          row['dirty'] = jsonEncode(data) != jsonEncode(payload(row));
          row['serial'] = reply['serial'];
          row.remove('conflict');
          row.remove('local_only');
        } on Failure catch (e) {
          if (![404, 409, 422].contains(e.code)) rethrow;
          if (owner != uid) return;
          if (e.code == 409) {
            row['conflict'] = remote.firstWhere(
              (x) => x['version_id'] == id,
              orElse: () => null,
            );
          } else {
            // The server cannot store this version, for example because it was
            // replaced. Keep it here and let the other projects sync.
            row['local_only'] = true;
          }
        }
        await write(id, row);
      }
    } finally {
      syncing = false;
    }
  }

  File image(int id, J a) {
    final digest = a['digest'];
    if (digest is! String || !RegExp(r'^[a-zA-Z0-9]+$').hasMatch(digest)) {
      throw Failure(0, 'Invalid image reference.');
    }
    return File('${root.path}/${uid}_${id}_$digest.jpg');
  }

  File pdf(int guide) => File('${root.path}/${uid}_$guide.pdf');

  /// A downloaded project opens from the phone. Otherwise the library is asked
  /// first, and a recently viewed copy is used only when it cannot answer.
  Future<J> detail(int id, {void Function()? onWait}) async {
    final cached = rows[id]?['package'];
    if (cached != null) {
      final owner = uid;
      final copy = J.from(cached);
      for (final a in copy['assets'] ?? const []) {
        if (a['url'] != null) continue;
        if (a['digest'] is! String ||
            !RegExp(r'^[a-f0-9]{64}$').hasMatch(a['digest'])) {
          copy['damaged'] = true;
          continue;
        }
        checkOwner(owner);
        final f = image(id, a);
        if (!await intact(f, a['digest'])) {
          copy['damaged'] = true;
          if (await f.exists()) await f.delete();
        }
      }
      checkOwner(owner);
      return copy;
    }
    final old = await shelved(id);
    try {
      final v = await read(
        'projects/$id',
        onWait: onWait,
        limit: old == null ? null : const Duration(seconds: 20),
      );
      await shelve(id, v);
      return v;
    } on Exception catch (error) {
      if (error is Failure &&
          error.reason == null &&
          const [403, 404, 410].contains(error.code)) {
        // Withdrawn by the library, so the copy must go too.
        await unshelve(id);
        rethrow;
      }
      if (old == null) rethrow;
      // Picture links in the copy have expired and prices may have changed.
      return {
        ...old.data,
        'saved_at': old.at.millisecondsSinceEpoch,
        'offline': false,
        'billing': false,
      };
    }
  }

  void checkOwner(String owner) {
    if (owner != uid) throw Failure(401, 'Account changed.');
  }

  Future<bool> intact(File f, String digest) async =>
      await f.exists() &&
      (await sha256.bind(f.openRead()).first).toString() == digest;
  Future<File> install(File target, List<int> bytes, String owner) async {
    final part = File(
      '${target.path}.${DateTime.now().microsecondsSinceEpoch}.part',
    );
    try {
      await part.writeAsBytes(bytes, flush: true);
      checkOwner(owner);
      return await part.rename(target.path);
    } on FileSystemException {
      throw Failure(0, 'Cannot save. Check free space and retry.');
    } finally {
      if (await part.exists()) await part.delete();
    }
  }

  Future<void> download(J v, J row, void Function(double) progress) async {
    if (v['offline'] != true && v['offline'] != 1) {
      throw Failure(403, 'Online only');
    }
    final owner = uid;
    final images = (v['assets'] as List)
        .where((a) => a['kind'] == 'image')
        .toList();
    var size = 0;
    var n = 0;
    for (final a in images) {
      checkOwner(owner);
      final file = image(v['id'], a);
      if (!await file.exists() ||
          !validBytes(await file.readAsBytes(), a['digest'])) {
        final bytes = await http
            .readBytes(Uri.parse(a['url']))
            .timeout(const Duration(seconds: 40));
        if (!validBytes(bytes, a['digest'])) {
          throw Failure(0, 'Image verification failed.');
        }
        await install(file, bytes, owner);
      }
      size += await file.length();
      progress(++n / images.length);
    }
    checkOwner(owner);
    row['package'] = {
      ...v,
      'assets': [
        for (final a in images) {...a, 'url': null},
      ],
    };
    row['size'] = size;
    row['downloaded'] = true;
    await update(row);
  }

  Future<void> remove(J row) async {
    final id = row['version_id'];
    for (final a in row['package']?['assets'] ?? []) {
      final f = image(id, a);
      if (await f.exists()) await f.delete();
    }
    row.remove('package');
    row['downloaded'] = false;
    row['size'] = 0;
    await update(row);
  }

  Future<void> refreshHistory() async {
    if (session == null) return;
    final owner = uid;
    final records = (await request('purchases'))['data'];
    if (uid != owner) return;
    final prior = history;
    history = records;
    await write(-1, history);
    for (final id in {
      ...prior,
      ...records,
    }.map((p) => p['guide_id'] as int).toSet()) {
      checkOwner(owner);
      final f = pdf(id);
      if (await f.exists() && !await validGuide(id, f)) {
        await f.delete();
      }
    }
  }

  Future<bool> validGuide(int id, File f) async {
    if (!await f.exists()) return false;
    final digest = (await sha256.bind(f.openRead()).first).toString();
    return history.any(
      (p) => p['guide_id'] == id && canRead(p) && p['digest'] == digest,
    );
  }

  Future<File> guide(int id) async {
    final owner = uid;
    if (session == null) throw Failure(401, 'Sign in first.');
    final f = pdf(id);
    if (await validGuide(id, f)) {
      checkOwner(owner);
      return f;
    }
    if (await f.exists()) await f.delete();
    checkOwner(owner);
    if (!history.any((p) => p['guide_id'] == id && canRead(p))) {
      throw Failure(403, 'Restore your purchases to check access.');
    }
    final info = await request('guides/$id', 'POST');
    if (owner != uid) throw Failure(403, 'Session changed.');
    if (Uri.parse(info['url']).origin != Uri.parse(base).origin) {
      throw Failure(0, 'Unexpected download host');
    }
    final req = http.Request('GET', Uri.parse(info['url']))
      ..followRedirects = false
      ..headers['Authorization'] = 'Bearer ${session!['token']}';
    final res = await req.send().timeout(const Duration(seconds: 30));
    if (res.statusCode != 200) {
      await res.stream.listen(null).cancel();
      throw Failure(
        res.statusCode,
        'Guide unavailable. Refresh purchases and retry.',
      );
    }
    final data = await res.stream.toBytes().timeout(
      const Duration(seconds: 60),
    );
    if (!validBytes(data, info['digest'])) {
      throw Failure(0, 'Guide verification failed.');
    }
    if (owner != uid) throw Failure(403, 'Session changed.');
    if (!history.any(
      (p) => p['guide_id'] == id && canRead(p) && p['digest'] == info['digest'],
    )) {
      throw Failure(409, 'Guide changed. Refresh purchases.');
    }
    await install(f, data, owner);
    checkOwner(owner);
    if (!await validGuide(id, f)) {
      if (await f.exists()) await f.delete();
      throw Failure(403, 'Access changed.');
    }
    checkOwner(owner);
    return f;
  }

  Future<void> event(String name) async {
    if (settings['analytics'] == true) {
      try {
        await request('events', 'POST', {
          'consent': settings['analytics'],
          'event': name,
        });
      } catch (_) {}
    }
  }
}
