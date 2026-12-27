import 'dart:async';

import 'package:craft_library/main.dart';
import 'package:craft_library/payments.dart';
import 'package:craft_library/video.dart';
import 'package:craft_library/store.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:in_app_purchase/in_app_purchase.dart';

PurchaseDetails item(PurchaseStatus status) => PurchaseDetails(
  productID: 'fixture',
  verificationData: PurchaseVerificationData(
    localVerificationData: '',
    serverVerificationData: 'fixture',
    source: 'test',
  ),
  transactionDate: null,
  status: status,
)..pendingCompletePurchase = true;
void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  test(
    'stream serializes callbacks and restore retries a transient failure',
    () async {
      final events = StreamController<List<PurchaseDetails>>(sync: true);
      final account = ReceiptStore()..session = {'id': 1, 'account': 'fixture'};
      int restored = 0, completed = 0;
      final payments = Payments(
        () {},
        enabled: true,
        account: account,
        stream: events.stream,
        complete: (p) async {
          completed++;
        },
        restoreStore: (binding) async {
          expect(binding, 'fixture');
          restored++;
        },
      );
      events.add([item(PurchaseStatus.purchased)]);
      await payments.queue;
      expect(payments.pending.length, 1);
      expect(account.history, isEmpty);
      await payments.restore();
      expect(payments.pending, isEmpty);
      events.add([
        item(PurchaseStatus.restored),
        item(PurchaseStatus.purchased),
      ]);
      await payments.queue;
      expect(completed, 1);
      expect(restored, 1);
      expect(account.history.length, 1);
      payments.dispose();
      await events.close();
    },
  );

  test('lost acknowledgement response retries verification only', () async {
    final account = LostResponseStore()
      ..session = {'id': 2, 'account': 'fixture'};
    var count = 0;
    final payments = Payments(
      () {},
      account: account,
      enabled: true,
      stream: const Stream.empty(),
      complete: (p) async {
        count++;
      },
    );
    await payments.handle([item(PurchaseStatus.purchased)]);
    expect(payments.pending.length, 1);
    await payments.handle([item(PurchaseStatus.restored)]);
    expect(account.requests, [true, false, false]);
    expect(count, 1);
    expect(payments.pending, isEmpty);
    payments.dispose();
  });
  test("launch and protected screens make zero requests", () async {
    final probe = Probe();
    for (final screen in Surface.values) {
      expect(
        await guardedPlacement(screen, const AdRules({}), probe, consent: true),
        isNull,
      );
      final flags = AdRules({"master": true, screen.name: true}, local: true);
      expect(
        await guardedPlacement(screen, flags, probe, consent: false),
        isNull,
      );
      if (![Surface.home, Surface.explore, Surface.category].contains(screen)) {
        expect(
          await guardedPlacement(screen, flags, probe, consent: true),
          isNull,
        );
      }
    }
    expect(probe.calls, 0);
  });
  for (final s in [
    PurchaseStatus.pending,
    PurchaseStatus.canceled,
    PurchaseStatus.error,
  ]) {
    test('no verification or entitlement for ${s.name}', () async {
      expect(
        await processPurchase(
          item(s),
          (_) => throw StateError('verify'),
          () => throw StateError('complete'),
        ),
        s.name,
      );
    });
  }
  for (final s in [PurchaseStatus.purchased, PurchaseStatus.restored]) {
    test(
      'verify, complete, reverify and suppress duplicate acknowledgement ${s.name}',
      () async {
        int calls = 0, completions = 0;
        Future<String> verify(bool client) async {
          calls++;
          return completions == 0 ? 'requires_completion' : 'active';
        }

        for (var i = 0; i < 2; i++) {
          expect(
            await processPurchase(item(s), verify, () async {
              completions++;
            }),
            'active',
          );
        }
        expect(calls, 3);
        expect(completions, 1);
      },
    );
  }
  test('network and completion errors leave no active result', () async {
    await expectLater(
      processPurchase(
        item(PurchaseStatus.purchased),
        (_) => throw Exception(),
        () => fail('completion'),
      ),
      throwsException,
    );
    await expectLater(
      processPurchase(
        item(PurchaseStatus.restored),
        (_) async => 'requires_completion',
        () => throw Exception(),
      ),
      throwsException,
    );
    expect(
      await processPurchase(
        item(PurchaseStatus.restored),
        (_) async => 'revoked',
        () => fail('completion'),
      ),
      'revoked',
    );
  });
  test(
    'watch rejects wrong route, subdomain tricks, ports and mixed providers',
    () {
      final base = Uri.parse(endpoint).origin;
      expect(watchAddress('$base/watch/3?media=2', 3, 2), isTrue);
      for (final url in [
        '$base/watch/4?media=2',
        '$base/watch/3?media=2&next=x',
        '$base/admin',
      ]) {
        expect(watchAddress(url, 3, 2), isFalse);
      }
      for (final url in [
        'http://www.youtube.com/',
        'https://www.youtube.com.evil.test',
        'https://user@www.youtube.com/',
        'https://www.youtube.com:8443',
        'javascript:alert(1)',
        'https://www.instagram.com/',
      ]) {
        expect(providerOrigin('youtube', url), isFalse);
      }
      expect(
        providerOrigin('youtube', 'https://www.youtube.com/embed/abcdefghijk'),
        isTrue,
      );
      expect(
        providerOrigin('instagram', 'https://www.instagram.com/p/example/'),
        isTrue,
      );
    },
  );
  test('only ready authorised videos use the expected player', () {
    for (final k in ['youtube', 'instagram']) {
      final a = {
        'kind': k,
        'status': 'ready',
        'watch': '${Uri.parse(endpoint).origin}/watch/1?media=2',
        'embed_status': 'allowed',
      };
      expect(presentation(a), Presentation.embedded);
      expect(
        presentation({...a, 'watch': 'https://example.invalid/'}),
        Presentation.link,
      );
      expect(presentation({...a, 'embed_status': 'link'}), Presentation.link);
    }
    expect(
      presentation({'kind': 'video', 'status': 'ready'}),
      Presentation.native,
    );
    expect(
      presentation({'kind': 'video', 'status': 'queued'}),
      Presentation.processing,
    );
  });
}

class Probe implements AdService {
  int calls = 0;
  @override
  bool get enabled => true;
  @override
  Future<Never> request(Surface screen) async {
    calls++;
    throw StateError('unexpected ad');
  }
}

class ReceiptStore extends Store {
  int calls = 0;
  @override
  Future<J> request(String route, [String method = 'GET', J? body]) async {
    calls++;
    if (calls == 1) throw Failure(503, 'test');
    return {'state': calls == 2 ? 'requires_completion' : 'active'};
  }

  @override
  Future<void> refreshHistory() async {
    history = [
      {'state': 'active'},
    ];
  }
}

class LostResponseStore extends ReceiptStore {
  final requests = <bool>[];
  @override
  Future<J> request(String route, [String method = 'GET', J? body]) async {
    requests.add(body!['client_completion']);
    if (requests.length == 2) throw Failure(503, 'test');
    return {'state': requests.length == 1 ? 'requires_completion' : 'active'};
  }
}
