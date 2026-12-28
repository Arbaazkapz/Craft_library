import 'dart:async';
import 'dart:convert';

import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import 'store.dart';
import 'project.dart';
import 'payments.dart';

class Brand {
  static const name = String.fromEnvironment(
    'BRAND',
    defaultValue: 'Project Craft Library',
  );
  static const line = String.fromEnvironment(
    'TAGLINE',
    defaultValue: 'Find it. Learn it. Make it.',
  );
  static const links = {
    'Privacy': String.fromEnvironment('PRIVACY'),
    'Terms': String.fromEnvironment('TERMS'),
    'Support': String.fromEnvironment('SUPPORT'),
    'Website': String.fromEnvironment('WEBSITE'),
  };
  static const green = Color(0xff2F6B57),
      ivory = Color(0xffF7F5F0),
      sage = Color(0xffE8EFE8),
      ink = Color(0xff252A28),
      clay = Color(0xffD98263),
      gold = Color(0xffE9B86B);
  static const logo = Icons.gesture_rounded;
}

enum Surface {
  home,
  explore,
  category,
  onboarding,
  account,
  privacy,
  tutorial,
  video,
  reader,
  checkout,
  safety,
}

class AdRules {
  final bool local;
  final Map<String, bool> flags;
  const AdRules(this.flags, {this.local = false});
  bool allows(Surface surface, {required bool consent}) =>
      local &&
      consent &&
      flags['master'] == true &&
      const {
        Surface.home,
        Surface.explore,
        Surface.category,
      }.contains(surface) &&
      flags[surface.name] == true;
}

abstract interface class AdService {
  bool get enabled;
  Future<Widget?> request(Surface surface);
}

class NoAds implements AdService {
  const NoAds();
  @override
  bool get enabled => false;
  @override
  Future<Widget?> request(Surface surface) async => null;
}

Future<Widget?> guardedPlacement(
  Surface screen,
  AdRules rules,
  AdService service, {
  required bool consent,
}) async {
  if (!service.enabled || !rules.allows(screen, consent: consent)) return null;
  return service.request(screen);
}

const AdService ads = NoAds();

final store = Store();
final alerts = GlobalKey<ScaffoldMessengerState>();
void notify(Object e) {
  final text = e is Failure
      ? e.message
      : e is String
      ? e
      : fromConnection(e)
      ? libraryMessage(e)
      : 'Unable to complete or save this. Please try again.';
  alerts.currentState
    ?..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(text)));
}

Future<void> guarded(Future<void> Function() action) async {
  try {
    await action();
  } catch (e) {
    notify(e);
  }
}

Future<void> openLink(String url) async {
  if (!await launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication)) {
    notify('Cannot open this source.');
  }
}

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  try {
    await store.init();
    runApp(const StudioApp());
  } catch (_) {
    runApp(
      const MaterialApp(
        home: Scaffold(
          body: SafeArea(
            child: Center(
              child: Text('Cannot open local storage or API configuration.'),
            ),
          ),
        ),
      ),
    );
  }
}

class StudioApp extends StatelessWidget {
  const StudioApp({super.key});
  @override
  Widget build(BuildContext context) => MaterialApp(
    title: Brand.name,
    debugShowCheckedModeBanner: false,
    scaffoldMessengerKey: alerts,
    theme: ThemeData(
      useMaterial3: true,
      scaffoldBackgroundColor: Brand.ivory,
      colorScheme: ColorScheme.fromSeed(
        seedColor: Brand.green,
        primary: Brand.green,
        surface: Brand.ivory,
        onSurface: Brand.ink,
      ),
      appBarTheme: const AppBarTheme(backgroundColor: Brand.ivory),
      inputDecorationTheme: const InputDecorationTheme(
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.all(Radius.circular(16)),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(minimumSize: const Size(48, 52)),
      ),
    ),
    home: const Home(),
  );
}

Widget heading(String s) => Padding(
  padding: const EdgeInsets.symmetric(vertical: 14),
  child: Text(
    s,
    style: const TextStyle(
      fontSize: 23,
      fontWeight: FontWeight.w700,
      letterSpacing: -.6,
    ),
  ),
);
Widget hint(String s) => Padding(
  padding: const EdgeInsets.symmetric(vertical: 10),
  child: Text(s, style: const TextStyle(height: 1.5)),
);
Widget tile(
  String title,
  String subtitle,
  IconData icon,
  VoidCallback onTap, {
  Widget? end,
}) => Card(
  color: Colors.white,
  elevation: 0,
  margin: const EdgeInsets.only(bottom: 10),
  child: ListTile(
    contentPadding: const EdgeInsets.all(12),
    leading: Icon(icon, color: Brand.green),
    title: Text(title),
    subtitle: Text(subtitle),
    trailing: end ?? const Icon(Icons.chevron_right),
    onTap: onTap,
  ),
);

class Home extends StatefulWidget {
  const Home({super.key});
  @override
  State<Home> createState() => _HomeState();
}

class _HomeState extends State<Home> with WidgetsBindingObserver {
  int tab = 0, page = 1, requestId = 0;
  List categories = [], sections = [], items = [];
  String? category, section, level, minutes;
  final search = TextEditingController(),
      email = TextEditingController(),
      password = TextEditingController();
  Object? problem;
  DateTime? savedAt;
  Timer? again;
  int delay = 15;
  bool craftsFresh = false,
      loading = false,
      appending = false,
      more = false,
      waiting = false,
      register = false,
      busy = false;
  late final Payments pay;
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    pay = Payments(refresh);
    fetch();
    background();
    store.event('open');
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      background();
      if (problem != null) fetch(quiet: true);
    } else if (state == AppLifecycleState.paused) {
      again?.cancel();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    again?.cancel();
    pay.dispose();
    for (final c in [search, email, password]) {
      c.dispose();
    }
    super.dispose();
  }

  void refresh() {
    if (mounted) setState(() {});
  }

  Future<void> background() async {
    if (store.session == null) return;
    // Purchases refresh even when progress cannot sync, and the reverse.
    for (final task in [store.sync, store.refreshHistory]) {
      try {
        await task();
      } catch (_) {
        /* Persist unsynced changes for retry. */
      }
    }
    refresh();
  }

  bool get filtered =>
      category != null ||
      section != null ||
      level != null ||
      minutes != null ||
      search.text.isNotEmpty;

  /// [quiet] keeps the current list on screen until the answer arrives.
  Future<void> fetch({bool append = false, bool quiet = false}) async {
    final key = ++requestId;
    bool current() => mounted && key == requestId;
    again?.cancel();
    loading = true;
    appending = append;
    waiting = false;
    problem = null;
    if (!append) page = 1;
    if (!append && !quiet) {
      items = [];
      savedAt = null;
    }
    refresh();
    try {
      if (!append && !quiet) await showSaved(current);
      if (!craftsFresh) {
        final c = await patient('categories', current);
        if (!current()) return;
        categories = c['data'];
        sections = c['sections'];
        craftsFresh = true;
        await store.shelve(Store.crafts, c);
      }
      final query = Uri(
        queryParameters: {
          'page': '$page',
          if (category != null) 'category': category,
          if (section != null) 'section': section,
          if (level != null) 'level': level,
          if (minutes != null) 'minutes': minutes,
          if (search.text.isNotEmpty) 'q': search.text,
        },
      ).query;
      final res = await patient('projects?$query', current);
      if (!current()) return;
      items = [if (append) ...items, ...res['data']];
      savedAt = null;
      more = res['last_page'] > page;
      page++;
      delay = 15;
      if (!append && !filtered) await store.shelve(Store.newest, res);
    } catch (error) {
      if (current()) {
        problem = error;
        if (Trouble.of(error) == Trouble.offline) {
          // Look again by itself, less and less often, until the app is closed.
          again = Timer(Duration(seconds: delay), () => fetch(quiet: true));
          delay = delay < 150 ? delay * 2 : 300;
        }
      }
    } finally {
      if (key == requestId) {
        loading = false;
        waiting = false;
        refresh();
      }
    }
  }

  Future<J> patient(String route, bool Function() current) => store.read(
    route,
    wanted: current,
    onWait: () {
      waiting = true;
      refresh();
    },
  );

  /// Shows the last catalogue at once, marked as saved, while asking for news.
  Future<void> showSaved(bool Function() current) async {
    final crafts = categories.isEmpty
        ? await store.shelved(Store.crafts)
        : null;
    final newest = await store.shelved(Store.newest);
    if (!current()) return;
    if (crafts != null) {
      categories = crafts.data['data'];
      sections = crafts.data['sections'];
    }
    if (newest != null) {
      items = matching(
        newest.data['data'],
        category: category,
        section: section,
        level: level,
        minutes: minutes,
        text: search.text,
      );
      savedAt = newest.at;
      more = false;
    }
    refresh();
  }

  void reset() {
    category = section = level = minutes = null;
    search.clear();
    fetch();
  }

  Future<void> open(int id) async {
    await Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => Project(id, pay)),
    );
    refresh();
    await background();
  }

  Future<void> run(Future<void> Function() action) async {
    if (busy) return;
    busy = true;
    refresh();
    await guarded(action);
    busy = false;
    refresh();
  }

  Widget local(J r) => tile(
    r['title'],
    '${r['done'].length} steps done${r['downloaded'] ? ' · Offline · ${(r['size'] / 1024).ceil()} KB' : ''}${store.session != null && r['dirty'] == true ? (r['local_only'] == true ? ' · On this device only' : ' · Sync pending') : ''}',
    r['complete'] == true ? Icons.task_alt : Icons.bookmark_outline,
    () => open(r['version_id']),
    end: r['downloaded']
        ? IconButton(
            tooltip: 'Remove download',
            onPressed: () => run(() async {
              await store.remove(r);
            }),
            icon: const Icon(Icons.delete_outline),
          )
        : null,
  );
  List<Widget> discover() {
    final recent = store.rows.values.where(
      (r) => r['started'] == true && r['complete'] != true,
    );
    return [
      if (tab == 0) ...[
        Container(
          padding: const EdgeInsets.all(24),
          decoration: BoxDecoration(
            color: Brand.green,
            borderRadius: BorderRadius.circular(26),
          ),
          child: const Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Brand.logo, color: Brand.gold, size: 42),
              SizedBox(height: 22),
              Text(
                Brand.line,
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 32,
                  height: 1.12,
                  fontFamily: 'serif',
                ),
              ),
            ],
          ),
        ),
        if (recent.isNotEmpty) ...[
          heading('Continue making'),
          local(recent.last),
        ],
        heading('Explore a craft'),
        for (final c in categories)
          tile(
            c['name'],
            sections
                .where((s) => s['category_id'] == c['id'])
                .map((s) => s['name'])
                .join('  ·  '),
            switch (c['craft']) {
              'crochet' => Icons.all_inclusive,
              'stems' => Icons.local_florist_outlined,
              _ => Icons.bubble_chart_outlined,
            },
            () {
              tab = 1;
              category = '${c['id']}';
              fetch();
            },
          ),
        heading(
          savedAt == null ? 'New in the library' : 'Saved from your last visit',
        ),
      ] else ...[
        heading('Explore'),
        TextField(
          controller: search,
          textInputAction: TextInputAction.search,
          onSubmitted: (_) => fetch(),
          decoration: InputDecoration(
            hintText: 'Project or material',
            suffixIcon: IconButton(
              tooltip: 'Search',
              onPressed: fetch,
              icon: const Icon(Icons.search),
            ),
          ),
        ),
        Wrap(
          spacing: 8,
          children: [
            for (final c in categories)
              ChoiceChip(
                label: Text(c['name']),
                selected: category == '${c['id']}',
                onSelected: (yes) {
                  category = yes ? '${c['id']}' : null;
                  section = null;
                  fetch();
                },
              ),
          ],
        ),
        if (category != null)
          Wrap(
            spacing: 8,
            children: [
              for (final s in sections.where(
                (s) => '${s['category_id']}' == category,
              ))
                FilterChip(
                  label: Text(s['name']),
                  selected: section == '${s['id']}',
                  onSelected: (yes) {
                    section = yes ? '${s['id']}' : null;
                    fetch();
                  },
                ),
            ],
          ),
        Wrap(
          spacing: 10,
          children: [
            DropdownButton<String>(
              hint: const Text('Level'),
              value: level,
              items: [
                for (final s in ['Beginner', 'Intermediate', 'Advanced'])
                  DropdownMenuItem(value: s, child: Text(s)),
              ],
              onChanged: (v) {
                level = v;
                fetch();
              },
            ),
            DropdownButton<String>(
              value: minutes,
              hint: const Text('Time'),
              items: [
                for (final s in ['15', '30', '60', '120'])
                  DropdownMenuItem(value: s, child: Text('≤ $s min')),
              ],
              onChanged: (v) {
                minutes = v;
                fetch();
              },
            ),
            TextButton(onPressed: reset, child: const Text('Reset')),
          ],
        ),
      ],
      ...status(),
      for (final v in items)
        Card(
          clipBehavior: Clip.antiAlias,
          elevation: 0,
          color: Colors.white,
          child: InkWell(
            onTap: () => open(v['id']),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Image.network(
                  v['cover'],
                  height: 210,
                  fit: BoxFit.cover,
                  semanticLabel: v['title'],
                  errorBuilder: (_, e, s) =>
                      const Icon(Icons.image_not_supported_outlined),
                ),
                Padding(
                  padding: const EdgeInsets.all(18),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        v['title'],
                        style: Theme.of(context).textTheme.titleLarge,
                      ),
                      hint(
                        "${v['category']} · ${v['difficulty']} · ~${v['minutes']} min",
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      if (ads.enabled)
        FutureBuilder<Widget?>(
          future: guardedPlacement(
            tab == 0
                ? Surface.home
                : category == null
                ? Surface.explore
                : Surface.category,
            const AdRules({}),
            ads,
            consent: false,
          ),
          builder: (_, s) => s.data ?? const SizedBox.shrink(),
        ),
      if (loading && appending)
        const LinearProgressIndicator()
      else if (!loading && problem == null && items.isEmpty)
        hint(
          !filtered
              ? 'You are connected. No projects have been published yet.'
              : category != null &&
                    level == null &&
                    minutes == null &&
                    search.text.isEmpty
              ? 'No projects have been published in this category yet.'
              : 'No published projects match this selection.',
        )
      else if (!loading && problem == null && more)
        OutlinedButton(
          onPressed: () => fetch(append: true),
          child: const Text('Show more'),
        ),
    ];
  }

  List<Widget> status() => [
    if (loading && !appending) ...[
      const LinearProgressIndicator(),
      hint(
        waiting
            ? 'The server is starting. This can take a minute.'
            : 'Connecting to the craft library...',
      ),
    ] else if (!loading && problem != null) ...[
      hint(libraryMessage(problem!)),
      hint(
        savedAt == null
            ? 'Downloaded projects are under My projects.'
            : 'Showing a copy saved on ${dayOf(savedAt!)}. It may be out of date.',
      ),
      OutlinedButton(onPressed: fetch, child: const Text('Retry')),
      Text(
        'Support code: ${supportCode(problem!)}',
        style: Theme.of(context).textTheme.bodySmall,
      ),
    ],
  ];

  List<Widget> library() => [
    heading('My projects'),
    if (store.session != null)
      OutlinedButton.icon(
        onPressed: () => run(() async {
          await store.sync();
          await store.refreshHistory();
          notify('Sync checked.');
        }),
        icon: const Icon(Icons.sync),
        label: const Text('Sync now'),
      ),
    if (!store.rows.values.any(
      (r) =>
          r['saved'] == true ||
          r['started'] == true ||
          r['downloaded'] == true ||
          r['conflict'] != null,
    ))
      hint('Save a project or start a tutorial to keep it here.'),
    for (final r in store.rows.values.where(
      (r) =>
          r['conflict'] != null ||
          r['saved'] == true ||
          r['started'] == true ||
          r['downloaded'] == true ||
          r['done'].isNotEmpty ||
          r['cursor'] > 0,
    )) ...[
      local(r),
      if (r['conflict'] != null) ...[
        hint(
          'Another device has ${r['conflict']['done'].length} steps done. Choose which progress to keep.',
        ),
        Wrap(
          children: [
            for (final local in [true, false])
              TextButton(
                onPressed: () => run(() async {
                  final other = r.remove('conflict');
                  if (local) {
                    r['serial'] = other['serial'];
                    await store.update(r);
                  } else {
                    r['dirty'] = false;
                    await store.write(r['version_id'], r);
                  }
                  await store.sync();
                }),
                child: Text(local ? 'Keep this device' : 'Use other device'),
              ),
          ],
        ),
      ],
    ],
    if (store.session != null) ...[
      heading('Guide purchases'),
      for (final p in store.history)
        ListTile(
          title: Text("${p['title']} · v${p['revision']}"),
          subtitle: Text(
            p['state'] == 'active' && !canRead(p)
                ? 'Access unavailable'
                : p['state'],
          ),
          trailing: canRead(p)
              ? IconButton(
                  tooltip: 'Read PDF',
                  icon: const Icon(Icons.picture_as_pdf_outlined),
                  onPressed: () => run(() => readPdf(context, p['guide_id'])),
                )
              : null,
        ),
      if (pay.enabled)
        TextButton(
          onPressed: () => run(pay.restore),
          child: const Text('Restore Google Play purchases'),
        ),
    ],
  ];
  Future<void> delete() async {
    final yes = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Request deletion?'),
        content: TextField(
          controller: password,
          obscureText: true,
          decoration: const InputDecoration(labelText: 'Confirm password'),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Request deletion'),
          ),
        ],
      ),
    );
    if (yes == true) {
      await store.logout(password: password.text);
      pay.clearSession();
      notify('Request received. Access disabled.');
    }
    password.clear();
  }

  List<Widget> account() => [
    heading('Your studio'),
    if (store.session == null) ...[
      hint(
        'Guest work stays on this device, separate from signed-in projects. Sign in to sync new work or buy guides.',
      ),
      TextField(
        controller: email,
        keyboardType: TextInputType.emailAddress,
        decoration: const InputDecoration(labelText: 'Email'),
      ),
      const SizedBox(height: 12),
      TextField(
        controller: password,
        obscureText: true,
        decoration: const InputDecoration(
          labelText: 'Password',
          helperText: 'At least 12 characters for a new account',
        ),
      ),
      const SizedBox(height: 12),
      FilledButton(
        onPressed: busy
            ? null
            : () => run(() async {
                await store.authenticate(
                  register ? 'register' : 'login',
                  email.text,
                  password.text,
                );
                password.clear();
                if (register) {
                  register = false;
                  notify(
                    'Check your email and set your password to finish. If registered, sign in or request another link.',
                  );
                  return;
                }
                await background();
              }),
        child: Text(register ? 'Create account' : 'Sign in'),
      ),
      for (final purpose in ['reset', 'verify'])
        TextButton(
          onPressed: busy
              ? null
              : () => run(() async {
                  await store.request('auth/$purpose', 'POST', {
                    'email': email.text.trim(),
                  });
                  notify(
                    'If eligible, check your email for a link valid for 30 minutes.',
                  );
                }),
          child: Text(
            purpose == 'reset'
                ? 'Forgot password?'
                : 'Resend verification email',
          ),
        ),
      TextButton(
        onPressed: () {
          register = !register;
          refresh();
        },
        child: Text(
          register ? 'Already registered? Sign in' : 'Create an account',
        ),
      ),
    ] else ...[
      hint(store.session!['email']),
      OutlinedButton(
        onPressed: () => run(() async {
          await store.logout();
          pay.clearSession();
        }),
        child: const Text('Sign out'),
      ),
      TextButton(
        onPressed: () => run(() async {
          final data = await store.request('me');
          if (!mounted) return;
          await showDialog(
            context: context,
            builder: (ctx) => AlertDialog(
              title: const Text('Account export'),
              content: SingleChildScrollView(
                child: SelectableText(
                  const JsonEncoder.withIndent('  ').convert(data),
                ),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(ctx),
                  child: const Text('Close'),
                ),
              ],
            ),
          );
        }),
        child: const Text('View and copy account data'),
      ),
      TextButton(
        onPressed: () => run(delete),
        child: const Text('Request account deletion'),
      ),
    ],
    heading('Preferences'),
    for (final key in ['awake', 'analytics'])
      SwitchListTile(
        title: Text(
          key == 'awake'
              ? 'Keep screen awake during tutorials'
              : 'Share anonymous event counts',
        ),
        value: store.settings[key] ?? false,
        onChanged: (v) => run(() async {
          store.settings[key] = v;
          await store.write(0, store.settings);
          if (store.session != null) {
            await store.request('me', 'PUT', {
              'awake': store.settings['awake'] ?? false,
              'analytics': store.settings['analytics'] ?? false,
            });
          }
        }),
      ),
    if (environment != 'production')
      hint(
        'Test version. Projects marked SAMPLE only check that the app works.',
      ),
    hint(
      'Optional counts cover opens, starts, completions, saves and downloads. No advertising is enabled.',
    ),
    for (final link in Brand.links.entries.where(
      (x) => x.value.startsWith('https://'),
    ))
      ListTile(
        title: Text(link.key),
        trailing: const Icon(Icons.open_in_new),
        onTap: () => guarded(() => openLink(link.value)),
      ),
  ];
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text(Brand.name),
      actions: [if (busy) const CircularProgressIndicator()],
    ),
    body: SafeArea(
      child: RefreshIndicator(
        onRefresh: tab < 2 ? fetch : background,
        child: ListView(
          key: ValueKey(tab),
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(18, 8, 18, 24),
          children: switch (tab) {
            0 || 1 => discover(),
            2 => library(),
            _ => account(),
          },
        ),
      ),
    ),
    bottomNavigationBar: NavigationBar(
      selectedIndex: tab,
      onDestinationSelected: (i) {
        tab = i;
        if (i == 0) {
          reset();
        } else {
          refresh();
        }
      },
      destinations: const [
        NavigationDestination(icon: Icon(Icons.home_outlined), label: 'Home'),
        NavigationDestination(icon: Icon(Icons.search), label: 'Explore'),
        NavigationDestination(
          icon: Icon(Icons.bookmarks_outlined),
          label: 'My projects',
        ),
        NavigationDestination(
          icon: Icon(Icons.person_outline),
          label: 'Profile',
        ),
      ],
    ),
  );
}
