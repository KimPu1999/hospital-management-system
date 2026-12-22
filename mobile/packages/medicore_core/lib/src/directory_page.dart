import 'dart:async';

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import 'api_client.dart';
import 'auth_session.dart';
import 'models.dart';

class HospitalDirectoryPage extends StatefulWidget {
  const HospitalDirectoryPage({super.key, required this.session});
  final AuthSession session;

  @override
  State<HospitalDirectoryPage> createState() => _HospitalDirectoryPageState();
}

class _HospitalDirectoryPageState extends State<HospitalDirectoryPage> {
  final search = TextEditingController();
  Timer? debounce;
  List<DirectoryHospital> hospitals = [];
  final favorites = <String>{};
  int page = 1;
  bool hasMore = false;
  bool loading = true;
  bool loadingMore = false;
  String? error;

  @override
  void initState() {
    super.initState();
    _load();
    _loadFavorites();
  }

  @override
  void dispose() {
    debounce?.cancel();
    search.dispose();
    super.dispose();
  }

  Future<void> _load({bool reset = true}) async {
    if (reset) {
      setState(() { loading = true; error = null; page = 1; hospitals = []; });
    } else {
      setState(() => loadingMore = true);
    }
    try {
      final result = await widget.session.client.directoryHospitals(query: search.text.trim(), page: reset ? 1 : page + 1);
      final data = result['data'] is Map ? Map<String, dynamic>.from(result['data'] as Map) : <String, dynamic>{};
      final rows = data['hospitals'] is List ? (data['hospitals'] as List).whereType<Map>().map((item) => DirectoryHospital.fromJson(Map<String, dynamic>.from(item))).toList() : <DirectoryHospital>[];
      final pagination = data['pagination'] is Map ? Map<String, dynamic>.from(data['pagination'] as Map) : <String, dynamic>{};
      if (!mounted) return;
      setState(() {
        hospitals = reset ? rows : [...hospitals, ...rows.where((row) => !hospitals.any((existing) => existing.id == row.id))];
        page = (pagination['page'] as num?)?.toInt() ?? page;
        hasMore = pagination['has_more'] == true;
        loading = false;
        loadingMore = false;
      });
    } catch (exception) {
      if (mounted) setState(() { loading = false; loadingMore = false; error = exception.toString(); });
    }
  }

  Future<void> _loadFavorites() async {
    try {
      final result = await widget.session.client.directoryFavorites();
      final data = result['data'] is Map ? Map<String, dynamic>.from(result['data'] as Map) : <String, dynamic>{};
      final rows = data['hospitals'] is List ? data['hospitals'] as List : const [];
      if (mounted) setState(() => favorites.addAll(rows.whereType<Map>().map((row) => row['id']?.toString()).whereType<String>()));
    } catch (_) {
      // Public directory browsing remains available when the optional account
      // preference endpoint is unavailable.
    }
  }

  Future<void> _toggleFavorite(DirectoryHospital hospital) async {
    final currentlyFavorite = favorites.contains(hospital.id);
    try {
      if (currentlyFavorite) {
        await widget.session.client.removeHospitalFavorite(hospital.id);
        if (mounted) setState(() => favorites.remove(hospital.id));
      } else {
        await widget.session.client.setHospitalFavorite(hospital.id);
        if (mounted) setState(() => favorites.add(hospital.id));
      }
    } catch (exception) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Favorite could not be changed: $exception')));
    }
  }

  void _openHospital(DirectoryHospital hospital) {
    widget.session.client.recordRecentHospital(hospital.id);
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => HospitalProfilePage(session: widget.session, hospitalId: hospital.id, initial: hospital, favorite: favorites.contains(hospital.id))));
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Hospital directory')),
    body: RefreshIndicator(
      onRefresh: () => _load(),
      child: CustomScrollView(
        slivers: [
          SliverToBoxAdapter(child: Padding(padding: const EdgeInsets.fromLTRB(16, 16, 16, 8), child: TextField(controller: search, onChanged: (value) { debounce?.cancel(); debounce = Timer(const Duration(milliseconds: 350), _load); }, textInputAction: TextInputAction.search, onSubmitted: (_) => _load(), decoration: InputDecoration(labelText: 'Search hospitals', hintText: 'English or Myanmar name, city, locality', prefixIcon: const Icon(Icons.search), suffixIcon: search.text.isEmpty ? null : IconButton(onPressed: () { search.clear(); _load(); }, icon: const Icon(Icons.clear))))),
          if (loading) const SliverFillRemaining(child: Center(child: CircularProgressIndicator()))
          else if (error != null) SliverFillRemaining(hasScrollBody: false, child: _EmptyDirectory(title: 'Directory unavailable', message: error!, action: () => _load()))
          else if (hospitals.isEmpty) const SliverFillRemaining(hasScrollBody: false, child: _EmptyDirectory(title: 'No published hospitals', message: 'Hospitals appear here only after the official directory publication workflow releases them.'))
          else SliverPadding(padding: const EdgeInsets.all(16), sliver: SliverList(delegate: SliverChildBuilderDelegate((context, index) {
            if (index == hospitals.length) return hasMore ? Padding(padding: const EdgeInsets.symmetric(vertical: 12), child: OutlinedButton(onPressed: loadingMore ? null : () => _load(reset: false), child: loadingMore ? const CircularProgressIndicator() : const Text('Load more'))) : const SizedBox.shrink();
            final hospital = hospitals[index];
            return _HospitalCard(hospital: hospital, favorite: favorites.contains(hospital.id), onFavorite: () => _toggleFavorite(hospital), onOpen: () => _openHospital(hospital));
          }, childCount: hospitals.length + 1))),
        ],
      ),
    ),
  );
}

class HospitalProfilePage extends StatefulWidget {
  const HospitalProfilePage({super.key, required this.session, required this.hospitalId, this.initial, this.favorite = false});
  final AuthSession session;
  final String hospitalId;
  final DirectoryHospital? initial;
  final bool favorite;

  @override
  State<HospitalProfilePage> createState() => _HospitalProfilePageState();
}

class _HospitalProfilePageState extends State<HospitalProfilePage> {
  late Future<DirectoryHospital> profile;
  late bool favorite = widget.favorite;

  @override
  void initState() {
    super.initState();
    profile = _load();
  }

  Future<DirectoryHospital> _load() async {
    final result = await widget.session.client.directoryHospital(widget.hospitalId);
    final data = result['data'] is Map ? Map<String, dynamic>.from(result['data'] as Map) : <String, dynamic>{};
    final row = data['hospital'] is Map ? Map<String, dynamic>.from(data['hospital'] as Map) : <String, dynamic>{};
    return DirectoryHospital.fromJson(row);
  }

  Future<void> _toggle() async {
    try {
      if (favorite) {
        await widget.session.client.removeHospitalFavorite(widget.hospitalId);
      } else {
        await widget.session.client.setHospitalFavorite(widget.hospitalId);
      }
      if (mounted) setState(() => favorite = !favorite);
    } catch (exception) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Favorite could not be changed: $exception')));
    }
  }

  Future<void> _openDirections(DirectoryHospital hospital) async {
    final address = hospital.address;
    final latitude = address?['latitude'];
    final longitude = address?['longitude'];
    final query = latitude is num && longitude is num ? '$latitude,$longitude' : [address?['text'], address?['city'], address?['region']].whereType<String>().where((value) => value.trim().isNotEmpty).join(', ');
    if (query.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Verified location is not published for this hospital.')));
      return;
    }
    final uri = Uri.https('www.google.com', '/maps/search/', {'api': '1', 'query': query});
    if (!await launchUrl(uri, mode: LaunchMode.externalApplication) && mounted) ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Maps could not be opened on this device.')));
  }

  Future<void> _call(String? phone) async {
    if (phone == null || phone.isEmpty) return;
    final uri = Uri(scheme: 'tel', path: phone);
    if (!await launchUrl(uri) && mounted) ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Dialer could not be opened on this device.')));
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Hospital profile')),
    body: FutureBuilder<DirectoryHospital>(future: profile, builder: (context, snapshot) {
      if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
      if (snapshot.hasError) return _EmptyDirectory(title: 'Profile unavailable', message: snapshot.error.toString(), action: () => setState(() => profile = _load()));
      final hospital = snapshot.data!;
      final address = hospital.address;
      final contacts = hospital.contacts;
      return RefreshIndicator(onRefresh: () async => setState(() => profile = _load()), child: ListView(padding: const EdgeInsets.all(16), children: [
        Card(child: Padding(padding: const EdgeInsets.all(16), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text(hospital.name, style: Theme.of(context).textTheme.headlineSmall), if (hospital.nameMy != null) Text(hospital.nameMy!, style: Theme.of(context).textTheme.bodyLarge), if (hospital.type != null) Padding(padding: const EdgeInsets.only(top: 4), child: Text(hospital.type!)), if (hospital.description != null) Padding(padding: const EdgeInsets.only(top: 12), child: Text(hospital.description!)), const SizedBox(height: 12), Wrap(spacing: 8, runSpacing: 8, children: [OutlinedButton.icon(onPressed: _toggle, icon: Icon(favorite ? Icons.favorite : Icons.favorite_border), label: Text(favorite ? 'Favorited' : 'Favorite')), OutlinedButton.icon(onPressed: () => _openDirections(hospital), icon: const Icon(Icons.directions), label: const Text('Directions'))])])),
        if (address != null) _InfoCard(title: 'Published location', child: Text([address['text'], address['city'], address['region']].whereType<String>().where((value) => value.trim().isNotEmpty).join(', '))),
        if (contacts.isNotEmpty) _InfoCard(title: 'Published contacts', child: Column(children: contacts.map((contact) => ListTile(contentPadding: EdgeInsets.zero, title: Text(contact['label']?.toString() ?? 'Hospital contact'), subtitle: Text([contact['phone'], contact['email'], contact['website']].whereType<String>().join('\n')), trailing: contact['phone'] == null ? null : IconButton(onPressed: () => _call(contact['phone']?.toString()), icon: const Icon(Icons.phone), tooltip: 'Call hospital')).toList())),
        _InfoCard(title: 'Emergency directory status', child: Text(_emergencyText(hospital.emergencyStatus))),
        if (hospital.branches.isNotEmpty) _MapListCard(title: 'Branches', rows: hospital.branches, icon: Icons.business),
        if (hospital.departments.isNotEmpty) _MapListCard(title: 'Departments', rows: hospital.departments, icon: Icons.domain),
        if (hospital.services.isNotEmpty) _MapListCard(title: 'Published services', rows: hospital.services, icon: Icons.medical_services_outlined),
        if (hospital.branches.isEmpty && hospital.departments.isEmpty && hospital.services.isEmpty) const _InfoCard(title: 'Directory details', child: Text('No additional branch, department, or service records have been published.')),
      ]));
    }),
  );

  String _emergencyText(String status) => switch (status) { 'available' => 'Emergency directory capability is published as available.', 'unavailable' => 'Emergency directory capability is published as unavailable.', _ => 'Emergency availability has not been published or verified.' };
}

class _HospitalCard extends StatelessWidget {
  const _HospitalCard({required this.hospital, required this.favorite, required this.onFavorite, required this.onOpen});
  final DirectoryHospital hospital;
  final bool favorite;
  final VoidCallback onFavorite;
  final VoidCallback onOpen;

  @override
  Widget build(BuildContext context) => Card(margin: const EdgeInsets.only(bottom: 12), child: ListTile(onTap: onOpen, leading: const CircleAvatar(child: Icon(Icons.local_hospital)), title: Text(hospital.name), subtitle: Text([hospital.city, hospital.locality, hospital.type].whereType<String>().where((value) => value.isNotEmpty).join(' · ')), trailing: Wrap(children: [IconButton(onPressed: onFavorite, icon: Icon(favorite ? Icons.favorite : Icons.favorite_border), tooltip: 'Favorite hospital'), const Icon(Icons.chevron_right)]));
}

class _MapListCard extends StatelessWidget {
  const _MapListCard({required this.title, required this.rows, required this.icon});
  final String title;
  final List<Map<String, dynamic>> rows;
  final IconData icon;
  @override
  Widget build(BuildContext context) => _InfoCard(title: title, child: Column(children: rows.map((row) => ListTile(contentPadding: EdgeInsets.zero, leading: Icon(icon), title: Text(row['name']?.toString() ?? 'Published directory entry'), subtitle: Text([row['name_my'], row['description'], row['category']].whereType<String>().where((value) => value.isNotEmpty).join('\n')))).toList()));
}

class _InfoCard extends StatelessWidget {
  const _InfoCard({required this.title, required this.child});
  final String title;
  final Widget child;
  @override
  Widget build(BuildContext context) => Card(margin: const EdgeInsets.only(top: 12), child: Padding(padding: const EdgeInsets.all(16), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text(title, style: Theme.of(context).textTheme.titleMedium), const SizedBox(height: 8), child])));
}

class _EmptyDirectory extends StatelessWidget {
  const _EmptyDirectory({required this.title, required this.message, this.action});
  final String title;
  final String message;
  final VoidCallback? action;
  @override
  Widget build(BuildContext context) => Center(child: Padding(padding: const EdgeInsets.all(24), child: Column(mainAxisSize: MainAxisSize.min, children: [const Icon(Icons.local_hospital_outlined, size: 56), const SizedBox(height: 12), Text(title, style: Theme.of(context).textTheme.titleLarge, textAlign: TextAlign.center), const SizedBox(height: 8), Text(message, textAlign: TextAlign.center), if (action != null) Padding(padding: const EdgeInsets.only(top: 16), child: FilledButton(onPressed: action, child: const Text('Retry')))])));
}
