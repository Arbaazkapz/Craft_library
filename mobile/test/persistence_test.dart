import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:craft_library/store.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

void main() {
  test(
    'cached guide digest, superseded receipts, revoke and interrupted write',
    () async {
      sqfliteFfiInit();
      databaseFactory = databaseFactoryFfi;
      final root = await Directory.systemTemp.createTemp();
      final part = File('${root.path}/1_3.pdf.5.part');
      await part.writeAsString('x');
      final account = HistoryStore()..session = {'id': 1};
      await account.openLocal(root);
      expect(await part.exists(), isFalse);
      final doc = account.pdf(3);
      await account.install(doc, [97, 98, 99], '1');
      final active = {
        'guide_id': 3,
        'state': 'active',
        'digest':
            'ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad',
      };
      account.next = [
        active,
        {...active, 'state': 'revoked'},
      ];
      await account.refreshHistory();
      expect((await account.guide(3)).path, doc.path);
      await doc.writeAsString('corrupt');
      await expectLater(account.guide(3), throwsA(isA<Failure>()));
      expect(await doc.exists(), isFalse);
      await doc.writeAsString('abc');
      account.next = [
        {...active, 'digest': 'changed'},
      ];
      await account.refreshHistory();
      expect(await doc.exists(), isFalse);
      await doc.writeAsString('abc');
      account.next = [
        {...active, 'available': false},
      ];
      await account.refreshHistory();
      expect(await doc.exists(), isFalse);
      await doc.writeAsString('abc');
      account.next = [];
      await account.refreshHistory();
      expect(await doc.exists(), isFalse);
      await expectLater(
        account.install(doc, [1], '2'),
        throwsA(isA<Failure>()),
      );
      expect(await root.list().any((e) => e.path.endsWith('.part')), isFalse);
      await account.db.close();
      await root.delete(recursive: true);
    },
  );
  test('SQLite resume and offline image integrity survive restart, remain scoped, then remove', () async {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    final temp = await Directory.systemTemp.createTemp();
    final first = Store();
    await first.openLocal(temp);
    final row = blank(4, 'Test')..['saved'] = true;
    finishStep(row, 3);
    final asset = {
      'digest':
          'ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad',
      'kind': 'image',
      'url': 'unused',
    };
    await first.image(4, asset).writeAsString('abc');
    await first.download(
      {
        'id': 4,
        'offline': true,
        'steps': [1, 2, 3],
        'assets': [
          asset,
          {'kind': 'video', 'url': 'provider'},
        ],
      },
      row,
      (_) {},
    );
    await first.db.close();
    final second = Store();
    await second.openLocal(temp);
    expect(second.rows[4]!['cursor'], 1);
    expect(second.rows[4]!['saved'], true);
    final v = await second.detail(4);
    expect(v['assets'], hasLength(1));
    expect(v['assets'][0]['url'], isNull);
    expect(second.rows[4]!['dirty'], true);
    await second.image(4, asset).writeAsString('corrupt');
    expect((await second.detail(4))['damaged'], isTrue);
    expect(await second.image(4, asset).exists(), isFalse);
    second.session = {'id': 5};
    await second.pdf(3).writeAsString('test');
    await second.purgeOwner();
    expect(await second.pdf(3).exists(), false);
    await second.load();
    expect(second.rows, isEmpty);
    second.session = null;
    await second.load();
    await second.remove(second.rows[4]!);
    expect(await second.image(4, asset).exists(), isFalse);
    expect(second.rows[4]!['saved'], true);
    await second.db.close();
    await temp.delete(recursive: true);
  });
  test('a replaced project does not stop other progress from syncing', () async {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    final temp = await Directory.systemTemp.createTemp();
    final account = SyncStore()..session = {'id': 1};
    await account.openLocal(temp);
    await account.update(blank(1, 'Replaced'));
    await account.update(blank(2, 'Current'));
    await account.sync();
    expect(account.sent, ['library/1', 'library/2']);
    expect(account.rows[1]!['local_only'], isTrue);
    expect(account.rows[1]!['dirty'], isTrue);
    expect(account.rows[2]!['dirty'], isFalse);
    expect(account.rows[2]!['serial'], 1);
    expect(account.rows[9]!['title'], 'From server');
    expect(account.syncing, isFalse);
    account.down = true;
    await expectLater(account.sync(), throwsA(isA<Failure>()));
    await account.db.close();
    await temp.delete(recursive: true);
  });
  test('an unreadable saved sign-in opens the app as a guest', () async {
    for (final value in ['{broken', '[]', '{"id":1}']) {
      FlutterSecureStorage.setMockInitialValues({'session': value});
      expect(await Store().savedSession(), isNull);
    }
    FlutterSecureStorage.setMockInitialValues({
      'session': '{"id":1,"token":"fixture"}',
    });
    expect((await Store().savedSession())!['id'], 1);
    FlutterSecureStorage.setMockInitialValues({});
    expect(await Store().savedSession(), isNull);
  });
}

class SyncStore extends Store {
  final sent = <String>[];
  bool down = false;
  @override
  Future<J> request(String route, [String method = 'GET', J? body]) async {
    if (down) throw Failure(503, 'Offline');
    if (route == 'library') {
      return {
        'data': [
          {
            'version_id': 9,
            'title': 'From server',
            'saved': true,
            'cursor': 0,
            'done': [],
            'counters': {},
            'serial': 1,
            'total': 2,
          },
        ],
      };
    }
    sent.add(route);
    if (route == 'library/1') throw Failure(404, 'Replaced');
    return {'serial': 1};
  }
}

class HistoryStore extends Store {
  List next = [];
  @override
  Future<J> request(String route, [String method = 'GET', J? body]) async {
    if (route == 'purchases') return {'data': next};
    throw Failure(0, 'Offline');
  }
}
