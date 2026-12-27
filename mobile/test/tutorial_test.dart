import 'package:craft_library/main.dart';
import 'package:craft_library/payments.dart';
import 'package:craft_library/project.dart';
import 'package:craft_library/store.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

void main() {
  testWidgets('offline step screen completes after rotation and large text', (
    tester,
  ) async {
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(360, 800);
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    sqfliteFfiInit();
    await tester.runAsync(() async {
      store.db = await databaseFactoryFfiNoIsolate.openDatabase(
        inMemoryDatabasePath,
      );
      await store.db.execute(
        'CREATE TABLE entries(owner TEXT, id INTEGER, body TEXT, PRIMARY KEY(owner,id))',
      );
    });
    final row = blank(1, 'Fixture');
    row['downloaded'] = true;
    row['package'] = {
      'title': 'Internal fixture',
      'id': 1,
      'revision': 1,
      'cover': 1,
      'assets': [
        {
          'id': 1,
          'url': 'https://example.invalid/fixture',
          'alt': 'Fixture image',
        },
      ],
      'category': 'Test',
      'craft': 'beads',
      'credit': 'Fixture',
      'description': 'Test',
      'safety': 'Test',
      'outcome': 'Test',
      'dimensions': 'Test',
      'materials': [],
      'steps': [
        for (final i in [1, 2])
          {
            'instruction': 'Test field $i',
            'details': <String, String>{},
            if (i == 1) 'video_id': 2,
          },
      ],
    };
    store.rows[1] = row;
    final payments = Payments(() {});
    await tester.pumpWidget(
      MaterialApp(
        home: MediaQuery(
          data: const MediaQueryData(textScaler: TextScaler.linear(1.5)),
          child: Project(1, payments),
        ),
      ),
    );
    await tester.pumpAndSettle();
    Future<void> tap(String text) async {
      await tester.scrollUntilVisible(
        find.text(text),
        160,
        scrollable: find.byType(Scrollable).first,
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text(text));
      await tester.pumpAndSettle();
    }

    await tap('Start tutorial');
    expect(find.text('Step 1 of 2'), findsOneWidget);
    expect(find.text('Watch this step'), findsOneWidget);
    await tap('Complete step');
    tester.view.physicalSize = const Size(800, 360);
    await tester.pumpAndSettle();
    expect(row['cursor'], 1);
    await tap('Complete step');
    expect(row['complete'], true);
    expect(row['done'], [0, 1]);
    await tap('Start over');
    expect(row['done'], isEmpty);
    expect(row['cursor'], 0);
    expect(row['complete'], false);
    expect(tester.takeException(), isNull);
    await tester.runAsync(() async {
      await store.db.close();
    });
    payments.dispose();
  });
}
