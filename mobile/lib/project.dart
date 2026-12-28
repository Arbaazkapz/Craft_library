import 'video.dart';

import 'package:material_ui/material_ui.dart';
import 'package:wakelock_plus/wakelock_plus.dart';

import 'store.dart';
import 'main.dart';
import 'payments.dart';

class Project extends StatefulWidget {
  final int id;
  final Payments payments;
  const Project(this.id, this.payments, {super.key});
  @override
  State<Project> createState() => _ProjectState();
}

class _ProjectState extends State<Project> {
  late Future<J> future;
  late J row;
  late final String owner = store.uid;
  bool reading = false, waiting = false;
  double? downloading;
  @override
  void initState() {
    super.initState();
    future = load();
  }

  Future<J> load() async {
    final initial = owner;
    final v = await store.detail(
      widget.id,
      onWait: () {
        waiting = true;
        refresh();
      },
    );
    store.checkOwner(initial);
    row = store.rows[widget.id] ?? blank(widget.id, v['title']);
    return v;
  }

  void refresh() {
    if (mounted) setState(() {});
  }

  Future<void> save() async {
    refresh();
    await guarded(() {
      store.checkOwner(owner);
      return store.update(row);
    });
  }

  void mode(bool active) {
    reading = active;
    if (active) {
      row['started'] = true;
      save();
      store.event('start');
    }
    if (store.settings['awake'] == true) {
      guarded(() => WakelockPlus.toggle(enable: active));
    }
    refresh();
  }

  @override
  void dispose() {
    if (reading && store.settings['awake'] == true) WakelockPlus.disable();
    super.dispose();
  }

  Widget picture(J v, int id) {
    final a = v['assets'].firstWhere((a) => a['id'] == id);
    return ClipRRect(
      borderRadius: BorderRadius.circular(20),
      child: AspectRatio(
        aspectRatio: 1.35,
        child: Image(
          image: a['url'] == null
              ? FileImage(store.image(widget.id, a))
              : NetworkImage(a['url']),
          semanticLabel: a['alt'],
          fit: BoxFit.contain,
          errorBuilder: (_, e, s) => Center(child: Text(a['alt'])),
        ),
      ),
    );
  }

  List<Widget> overview(J v) {
    final guide = v['guide'];
    final owned =
        guide != null &&
        store.history.any((p) => p['guide_id'] == guide['id'] && canRead(p));
    return [
      if (v['saved_at'] != null)
        hint(
          'Showing a copy saved on ${dayOf(DateTime.fromMillisecondsSinceEpoch(v['saved_at']))}. It may be out of date. Pictures need a connection.',
        ),
      picture(v, v['cover']),
      heading(v['title']),
      Text(
        "${v['category']}  ·  ${v['difficulty']}  ·  ~${v['minutes']} min",
        style: const TextStyle(color: Brand.green, fontWeight: FontWeight.w600),
      ),
      hint("${v['description']}\n${v['outcome']} · ${v['dimensions']}"),
      Text("${v['credit']} · Revision ${v['revision']}"),
      if (v['profile'] != null)
        TextButton(
          onPressed: () => guarded(() => openLink(v['profile'])),
          child: const Text('Creator profile'),
        ),
      if (v['substitutions'] != null) hint(v['substitutions']),
      if (v['finishing'] != null) hint(v['finishing']),
      if (v['notice'] != null) hint(v['notice']),
      heading('Before you begin'),
      Container(
        decoration: BoxDecoration(
          color: Brand.sage,
          borderRadius: BorderRadius.circular(14),
        ),
        padding: const EdgeInsets.all(16),
        child: Text(v['safety']),
      ),
      heading('Materials & tools'),
      for (final m in v['materials'])
        CheckboxListTile(
          value: row['m${m['id']}'] ?? false,
          onChanged: (yes) {
            row['m${m['id']}'] = yes;
            save();
          },
          title: Text(m['name']),
          subtitle: Text("${m['quantity']} ${m['unit']}"),
        ),
      FilledButton(
        onPressed: () => mode(true),
        child: Text(
          row['complete'] == true
              ? 'Review steps'
              : row['started'] == true
              ? 'Resume tutorial'
              : 'Start tutorial',
        ),
      ),
      if (row['downloaded'] == true)
        hint(
          v['damaged'] == true
              ? 'An image is missing or damaged. Remove the download in My projects and download again. Written instructions remain available.'
              : 'Available offline. Video requires a connection.',
        )
      else if (v['offline'] == true || v['offline'] == 1)
        if (downloading == null)
          OutlinedButton.icon(
            onPressed: () => guarded(() async {
              store.checkOwner(owner);
              downloading = 0;
              refresh();
              try {
                await store.download(v, row, (value) {
                  downloading = value;
                  refresh();
                });
                store.event('download');
              } finally {
                downloading = null;
                refresh();
              }
            }),
            icon: const Icon(Icons.download_outlined),
            label: const Text('Download text & images'),
          )
        else
          LinearProgressIndicator(value: downloading),
      if (guide != null) ...[
        heading('Printable guide'),
        hint(
          "PDF · Revision ${v['revision']}\n${v['steps'].length} steps with materials, safety notes and instructions.\nPreview · ${v['steps'][0]['instruction']}",
        ),
        if (owned)
          FilledButton(
            onPressed: () => guarded(() => readPdf(context, guide['id'])),
            child: const Text('Read purchased PDF'),
          )
        else if (widget.payments.enabled &&
            v['billing'] == true &&
            row['downloaded'] != true)
          OutlinedButton(
            onPressed: () =>
                guarded(() => widget.payments.buy(context, guide['sku'])),
            child: const Text('Check Google Play price'),
          )
        else
          hint('Purchasing is unavailable in this build or offline.'),
      ],
    ];
  }

  Widget counter(int index, String name) {
    final key = "${row['cursor']}-$index";
    final map = row['counters'];
    final value = map[key] ?? 0;
    return Wrap(
      crossAxisAlignment: WrapCrossAlignment.center,
      children: [
        Text('$name   $value'),
        IconButton(
          tooltip: 'Decrease $name',
          onPressed: value == 0
              ? null
              : () {
                  map[key] = value - 1;
                  save();
                },
          icon: const Icon(Icons.remove_circle_outline),
        ),
        IconButton(
          tooltip: 'Increase $name',
          onPressed: value >= 999999
              ? null
              : () {
                  map[key] = value + 1;
                  save();
                },
          icon: const Icon(Icons.add_circle_outline),
        ),
      ],
    );
  }

  List<Widget> steps(J v) {
    final i = row['cursor'] as int;
    final list = v['steps'] as List;
    final s = list[i];
    final done = row['done'] as List;
    final names = switch (v['craft']) {
      'crochet' => ['Rows', 'Stitches'],
      'stems' => ['Parts', 'Twists'],
      _ => ['Beads', 'Repeats'],
    };
    return [
      LinearProgressIndicator(
        value: done.length / list.length,
        semanticsLabel: 'Completed steps',
      ),
      heading('Step ${i + 1} of ${list.length}'),
      Text('${done.length} complete'),
      if (s['image'] != null) picture(v, s['image']),
      Padding(
        padding: const EdgeInsets.symmetric(vertical: 20),
        child: Text(
          s['instruction'],
          style: const TextStyle(fontSize: 21, height: 1.45),
        ),
      ),
      for (final e in (s['details'] as Map).entries)
        hint('${e.key} · ${e.value}'),
      for (int k = 0; k < 2; k++) counter(k, names[k]),
      if (v['troubleshooting'] != null)
        ExpansionTile(
          title: const Text('Troubleshooting'),
          children: [hint(v['troubleshooting'])],
        ),
      Wrap(
        alignment: WrapAlignment.spaceBetween,
        children: [
          TextButton(
            onPressed: i == 0
                ? null
                : () {
                    row['cursor']--;
                    save();
                  },
            child: const Text('Previous'),
          ),
          TextButton(
            onPressed: i == list.length - 1
                ? null
                : () {
                    row['cursor']++;
                    save();
                  },
            child: const Text('Next'),
          ),
        ],
      ),
      if (done.length == list.length) ...[
        heading('Project complete'),
        OutlinedButton(
          onPressed: () => mode(false),
          child: const Text('Back to overview'),
        ),
        TextButton(
          onPressed: () {
            startOver(row);
            save();
          },
          child: const Text('Start over'),
        ),
      ] else
        FilledButton(
          onPressed: () {
            finishStep(row, list.length);
            if (done.length == list.length) {
              row['complete'] = true;
              store.event('finish');
            }
            save();
          },
          child: Text(
            done.contains(i) ? 'Next unfinished step' : 'Complete step',
          ),
        ),
    ];
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<J>(
    future: future,
    builder: (context, snapshot) {
      final v = snapshot.data;
      return PopScope(
        canPop: !reading,
        onPopInvokedWithResult: (popped, result) {
          if (!popped) mode(false);
        },
        child: Scaffold(
          appBar: AppBar(
            title: Text(reading ? 'Step mode' : 'Project'),
            actions: ifReady(v),
          ),
          body: SafeArea(
            child: v == null
                ? Center(
                    child: Padding(
                      padding: const EdgeInsets.all(24),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children:
                            snapshot.hasError &&
                                snapshot.connectionState == ConnectionState.done
                            ? [
                                hint(Trouble.of(snapshot.error!).message),
                                OutlinedButton(
                                  onPressed: () {
                                    waiting = false;
                                    future = load();
                                    refresh();
                                  },
                                  child: const Text('Retry'),
                                ),
                              ]
                            : [
                                const CircularProgressIndicator(),
                                if (waiting)
                                  hint(
                                    'The server is starting. This can take a minute.',
                                  ),
                              ],
                      ),
                    ),
                  )
                : ListView(
                    key: ValueKey(reading ? row['cursor'] : -1),
                    padding: const EdgeInsets.all(18),
                    children: [
                      ...reading ? steps(v) : overview(v),
                      for (final id in <int>{
                        if (reading &&
                            v['steps'][row['cursor']]['video_id'] != null)
                          v['steps'][row['cursor']]['video_id'],
                        if (v['video'] != null) v['video'],
                      })
                        tile(
                          id == v['video']
                              ? 'Watch project'
                              : 'Watch this step',
                          'Online video',
                          Icons.play_circle_outline,
                          () => Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => Watch(widget.id, id),
                            ),
                          ),
                        ),
                    ],
                  ),
          ),
        ),
      );
    },
  );
  List<Widget> ifReady(J? v) => v == null
      ? []
      : [
          IconButton(
            tooltip: row['saved'] ? 'Unsave' : 'Save',
            onPressed: () {
              row['saved'] = !row['saved'];
              save();
              if (row['saved']) store.event('save');
            },
            icon: Icon(row['saved'] ? Icons.bookmark : Icons.bookmark_outline),
          ),
        ];
}
