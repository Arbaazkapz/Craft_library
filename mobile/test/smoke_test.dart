import 'dart:convert';
import 'dart:io';

import 'package:craft_library/main.dart';
import 'package:craft_library/store.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

void main() {
  test('resume after serialization, skip completed steps and finish once', () {
    final a = blank(12, 'Test');
    a['saved'] = true;
    a['cursor'] = 1;
    a['counters']['1-0'] = 3;
    finishStep(a, 3);
    final b = jsonDecode(jsonEncode(a));
    expect(b['cursor'], 2);
    expect(b['counters']['1-0'], 3);
    finishStep(b, 3);
    expect(b['cursor'], 0);
    finishStep(b, 3);
    finishStep(b, 3);
    expect(b['done'], [1, 2, 0]);
    expect(b['saved'], true);
  });
  test('offline package data stays on device', () async {
    final local = Store();
    final row = blank(2, 'Test');
    row['package'] = {'id': 2, 'steps': []};
    local.rows[2] = row;
    expect((await local.detail(2))['id'], 2);
    expect(payload(row).keys, isNot(contains('package')));
    expect(payload(row).keys, isNot(contains('title')));
    expect(
      validBytes(
        utf8.encode('abc'),
        'ba7816bf8f01cfea414140de5dae2223b00361a396177a9cb410ff61f20015ad',
      ),
      isTrue,
    );
    expect(validBytes([1], 'wrong'), isFalse);
    expect(NoAds().enabled, isFalse);
  });
  test('reject online-only content before fetching assets', () async {
    await expectLater(
      Store().download({'offline': false}, blank(1, 'Test'), (_) {}),
      throwsA(isA<Failure>()),
    );
  });
  test('private download paths are scoped to user and version', () {
    final local = Store()..root = Directory.systemTemp;
    final guest = local.image(42, {'digest': 'hash'}).path;
    local.session = {'id': 13};
    expect(local.image(42, {'digest': 'hash'}).path, isNot(guest));
    expect(local.pdf(2).path, endsWith('13_2.pdf'));
  });
  testWidgets(
    'guest can open empty library and settings even if API is offline',
    (tester) async {
      tester.view.physicalSize = const Size(360, 720);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      await tester.pumpWidget(const StudioApp());
      await tester.pumpAndSettle();
      expect(find.text(Brand.line), findsOneWidget);
      await tester.tap(find.text('My projects'));
      await tester.pumpAndSettle();
      expect(find.textContaining('Save a project'), findsOneWidget);
      await tester.tap(find.text('Profile'));
      await tester.pumpAndSettle();
      expect(find.text('Sign in'), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );
}
