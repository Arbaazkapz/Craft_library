import 'dart:convert';
import 'dart:io';

import 'package:craft_library/store.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

void main() {
  late HttpServer server;
  late Store store;
  late List<String> calls;
  late (int, String) Function(String path) answer;

  String project(int id) => jsonEncode({
    'id': id,
    'title': 'Project $id',
    'offline': true,
    'billing': true,
    'assets': [],
  });

  setUp(() async {
    HttpOverrides.global = null;
    calls = [];
    server = await HttpServer.bind(InternetAddress.loopbackIPv4, 0);
    server.listen((request) async {
      calls.add('${request.method} ${request.uri.path}');
      final (status, body) = answer(request.uri.path);
      request.response.statusCode = status;
      request.response.write(body);
      await request.response.close();
    });
    store = Store(base: 'http://127.0.0.1:${server.port}/api/v1')
      ..pause = const Duration(milliseconds: 1)
      ..patience = const Duration(seconds: 5);
  });
  tearDown(() => server.close(force: true));

  Future<Object> failing(Future<Object?> Function() action) async {
    try {
      await action();
    } catch (error) {
      return error;
    }
    throw StateError('Expected a failure');
  }

  test('each server answer has its own meaning', () async {
    const meanings = {
      401: Trouble.signIn,
      403: Trouble.denied,
      404: Trouble.missing,
      429: Trouble.busy,
      500: Trouble.down,
      502: Trouble.starting,
      503: Trouble.starting,
    };
    for (final MapEntry(key: status, value: trouble) in meanings.entries) {
      answer = (_) => (status, '{"message":"Fixture"}');
      final error = await failing(() => store.request('categories'));
      expect(Trouble.of(error), trouble, reason: '$status');
      expect(supportCode(error), 'http-$status');
      expect(libraryMessage(error), isNot(contains('127.0.0.1')));
    }
  });

  test('a missing server is told apart from a missing project', () async {
    // The exact answer the phone received while no server had been created.
    answer = (_) => (404, 'Not Found\n');
    final error = await failing(() => store.request('categories'));
    expect(supportCode(error), 'no_server');
    expect(Trouble.of(error), Trouble.down);
    answer = (_) => (
      503,
      '{"message":"Unavailable","code":"database_unavailable"}',
    );
    final outage = await failing(() => store.request('categories'));
    expect(supportCode(outage), 'database_unavailable');
    expect(Trouble.of(outage), Trouble.down);
  });

  test('reads wait for a waking server but purchases never repeat', () async {
    answer = (_) => calls.length < 4 ? (503, 'Starting') : (200, '{"data":[]}');
    var waits = 0;
    final result = await store.read('categories', onWait: () => waits++);
    expect(result['data'], isEmpty);
    expect(waits, 3);
    expect(calls.toSet(), {'GET /api/v1/categories'});
    calls.clear();
    await failing(() => store.request('verify', 'POST', {'token': 'fixture'}));
    expect(calls, ['POST /api/v1/verify']);
  });

  test('unreadable answers and closed servers are failures', () async {
    for (final body in ['<html>', '[]', '"text"']) {
      answer = (_) => (200, body);
      final error = await failing(() => store.request('categories'));
      expect(Trouble.of(error), Trouble.garbled, reason: body);
    }
    await server.close(force: true);
    final closed = await failing(() => store.read('categories'));
    expect(closed, isA<SocketException>());
    final nowhere = Store(base: 'http://craft-library.invalid/api/v1');
    final error = await failing(() => nowhere.read('categories'));
    expect(Trouble.of(error), Trouble.offline);
  });

  test('recent projects stay readable, expire and respect withdrawal', () async {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    final folder = await Directory.systemTemp.createTemp();
    await store.openLocal(folder);
    answer = (path) => (200, project(int.parse(path.split('/').last)));
    expect((await store.detail(7))['saved_at'], isNull);

    answer = (_) => (500, '{"message":"Server Error"}');
    final copy = await store.detail(7);
    expect(copy['title'], 'Project 7');
    expect(copy['saved_at'], isA<int>());
    expect(copy['offline'], isFalse);
    expect(copy['billing'], isFalse);

    // The host says there is no server. That is not a withdrawal.
    answer = (_) => (404, 'Not Found');
    expect((await store.detail(7))['title'], 'Project 7');
    answer = (_) => (404, '{"message":"Not Found"}');
    await failing(() => store.detail(7));
    expect(await store.shelved(7), isNull);

    final old = DateTime.now().subtract(const Duration(days: 8));
    await store.shelve(8, {'id': 8}, at: old);
    expect(await store.shelved(8), isNull);
    await store.shelve(Store.crafts, {'data': []});
    for (var id = 1; id <= 25; id++) {
      await store.shelve(id, {'id': id});
    }
    expect(await store.shelved(5), isNull);
    expect((await store.shelved(6))!.data['id'], 6);
    expect(await store.shelved(Store.crafts), isNotNull);
    expect(store.rows, isEmpty);

    // A deliberate download never depends on the server.
    store.rows[3] = blank(3, 'Mine')
      ..['package'] = {'id': 3, 'title': 'Mine', 'assets': []};
    await server.close(force: true);
    expect((await store.detail(3))['title'], 'Mine');
    await store.db.close();
    await folder.delete(recursive: true);
  });

  test('saved projects can be filtered without a connection', () {
    final items = [
      {
        'title': 'Flower',
        'description': 'Yarn',
        'category_id': 1,
        'subcategory_id': 2,
        'difficulty': 'Beginner',
        'minutes': 20,
      },
      {
        'title': 'Bracelet',
        'description': 'Beads',
        'category_id': 3,
        'subcategory_id': 6,
        'difficulty': 'Advanced',
        'minutes': 90,
      },
    ];
    expect(matching(items), hasLength(2));
    expect(matching(items, category: '3').single['title'], 'Bracelet');
    expect(matching(items, minutes: '30').single['title'], 'Flower');
    expect(matching(items, text: ' YARN ').single['title'], 'Flower');
    expect(matching(items, category: '1', level: 'Advanced'), isEmpty);
  });

  test('each environment has its own valid server setting', () {
    for (final name in ['development', 'staging', 'production']) {
      final config = jsonDecode(File('config/$name.json').readAsStringSync());
      expect(config['ENVIRONMENT'], name);
      final api = config['API'] as String;
      if (api.isEmpty) continue;
      expect('/api/v1'.allMatches(api), hasLength(1));
      expect(api, endsWith('/api/v1'));
      if (name != 'development') expect(api, startsWith('https://'));
    }
  });
}
