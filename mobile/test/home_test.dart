import 'package:craft_library/main.dart';
import 'package:craft_library/store.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

void main() {
  // Every request in a widget test is answered with status 400.
  testWidgets('home shows the saved catalogue when the library cannot answer', (
    tester,
  ) async {
    tester.view.devicePixelRatio = 1;
    tester.view.physicalSize = const Size(400, 2000);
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
      await store.shelve(Store.crafts, {
        'data': [
          {'id': 1, 'name': 'Crochet', 'craft': 'crochet'},
        ],
        'sections': [
          {'id': 2, 'category_id': 1, 'name': 'Designs'},
        ],
      });
      await store.shelve(Store.newest, {
        'data': [
          {
            'id': 7,
            'title': 'Saved flower',
            'description': 'Fixture',
            'cover': 'https://example.invalid/fixture',
            'category': 'Crochet',
            'category_id': 1,
            'subcategory_id': 2,
            'difficulty': 'Beginner',
            'minutes': 5,
          },
        ],
      });
    });
    await tester.pumpWidget(const StudioApp());
    for (var i = 0; i < 10; i++) {
      await tester.runAsync(
        () => Future<void>.delayed(const Duration(milliseconds: 30)),
      );
      await tester.pump();
    }
    expect(find.text('Crochet'), findsOneWidget);
    expect(find.text('Saved flower'), findsOneWidget);
    expect(find.text('Saved from your last visit'), findsOneWidget);
    expect(find.textContaining('temporarily unavailable'), findsOneWidget);
    expect(find.textContaining('Showing a copy saved on'), findsOneWidget);
    expect(find.text('Support code: http-400'), findsOneWidget);
    expect(find.textContaining('://'), findsNothing);
    expect(tester.takeException(), isNull);
  });
}
