import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'api_client.dart';
import 'auth_session.dart';
import 'directory_page.dart';
import 'models.dart';

class MedicoreApp extends StatefulWidget {
  const MedicoreApp({super.key, required this.config});
  final MobileAppConfig config;
  @override State<MedicoreApp> createState() => _MedicoreAppState();
}

class _MedicoreAppState extends State<MedicoreApp> {
  late final AuthSession session = AuthSession(MedicoreApiClient(storage: const FlutterSecureStorage(), tokenKey: widget.config.tokenKey, baseUrl: widget.config.apiBaseUrl));
  bool booting = true;
  bool onboardingComplete = false;
  bool registering = false;

  @override void initState() { super.initState(); _bootstrap(); }
  @override void dispose() { session.dispose(); super.dispose(); }

  Future<void> _bootstrap() async {
    await session.restore();
    final complete = await session.client.storage.read(key: 'medicore_onboarding_complete') == 'true';
    if (!mounted) return;
    setState(() { onboardingComplete = complete; booting = false; });
  }

  Future<void> _finishOnboarding() async {
    await session.client.storage.write(key: 'medicore_onboarding_complete', value: 'true');
    if (mounted) setState(() => onboardingComplete = true);
  }

  @override Widget build(BuildContext context) => AnimatedBuilder(
    animation: session,
    builder: (_, __) => MaterialApp(
      title: widget.config.title,
      debugShowCheckedModeBanner: false,
      themeMode: ThemeMode.system,
      localizationsDelegates: const [GlobalMaterialLocalizations.delegate, GlobalWidgetsLocalizations.delegate, GlobalCupertinoLocalizations.delegate],
      supportedLocales: const [Locale('en'), Locale('my')],
      theme: ThemeData(useMaterial3: true, colorSchemeSeed: const Color(0xff0d9488), brightness: Brightness.light, inputDecorationTheme: const InputDecorationTheme(border: OutlineInputBorder())),
      darkTheme: ThemeData(useMaterial3: true, colorSchemeSeed: const Color(0xff0d9488), brightness: Brightness.dark, inputDecorationTheme: const InputDecorationTheme(border: OutlineInputBorder())),
      home: booting || session.loading ? const _LoadingPage() : !onboardingComplete ? _OnboardingPage(onComplete: _finishOnboarding) : session.signedIn ? _HomePage(config: widget.config, session: session) : registering ? _RegisterPage(config: widget.config, session: session, onBack: () => setState(() => registering = false)) : _LoginPage(config: widget.config, session: session, onRegister: () => setState(() => registering = true)),
    ),
  );
}

class _OnboardingPage extends StatefulWidget { const _OnboardingPage({required this.onComplete}); final Future<void> Function() onComplete; @override State<_OnboardingPage> createState() => _OnboardingPageState(); }
class _OnboardingPageState extends State<_OnboardingPage> {
  final controller = PageController(); int page = 0;
  final slides = const [('Appointments', 'Manage your appointments through authorized hospital services.', Icons.calendar_month), ('Released records', 'Access medical information only after the hospital releases it to your patient context.', Icons.folder_shared), ('Secure care access', 'Connect to authorized hospitals and care teams with protected sign-in.', Icons.verified_user)];
  @override void dispose() { controller.dispose(); super.dispose(); }
  @override Widget build(BuildContext context) { final last = page == slides.length - 1; return Scaffold(body: SafeArea(child: Padding(padding: const EdgeInsets.all(24), child: Column(children: [const Spacer(), Icon(slides[0].$3, size: 76, color: Color(0xff0d9488)), const SizedBox(height: 24), Expanded(child: PageView.builder(controller: controller, onPageChanged: (value) => setState(() => page = value), itemCount: slides.length, itemBuilder: (_, index) => Column(children: [Text(slides[index].$1, textAlign: TextAlign.center, style: Theme.of(context).textTheme.headlineSmall), const SizedBox(height: 12), Text(slides[index].$2, textAlign: TextAlign.center, style: Theme.of(context).textTheme.bodyLarge)]))), Row(mainAxisAlignment: MainAxisAlignment.center, children: List.generate(slides.length, (index) => Semantics(label: 'Onboarding page ${index + 1}', selected: index == page, child: Container(width: index == page ? 22 : 8, height: 8, margin: const EdgeInsets.all(4), decoration: BoxDecoration(color: index == page ? const Color(0xff0d9488) : Colors.grey, borderRadius: BorderRadius.circular(8))))), const SizedBox(height: 24), Row(children: [TextButton(onPressed: widget.onComplete, child: const Text('Skip')), const Spacer(), FilledButton(onPressed: () { if (last) { widget.onComplete(); } else { controller.nextPage(duration: const Duration(milliseconds: 220), curve: Curves.easeOut); } }, child: Text(last ? 'Get started' : 'Next'))])]))); }
}

class _LoginPage extends StatefulWidget { const _LoginPage({required this.config, required this.session, required this.onRegister}); final MobileAppConfig config; final AuthSession session; final VoidCallback onRegister; @override State<_LoginPage> createState() => _LoginPageState(); }
class _LoginPageState extends State<_LoginPage> { final email = TextEditingController(); final password = TextEditingController(); final form = GlobalKey<FormState>(); bool reveal = false; @override void dispose() { email.dispose(); password.dispose(); super.dispose(); } @override Widget build(BuildContext context) => _AuthScaffold(title: widget.config.title, child: Form(key: form, child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [Text('Secure sign in for authorized patient access.', style: Theme.of(context).textTheme.bodyLarge), const SizedBox(height: 24), TextFormField(controller: email, autofillHints: const [AutofillHints.username], decoration: const InputDecoration(labelText: 'Email address'), keyboardType: TextInputType.emailAddress, validator: (value) => value == null || !value.contains('@') ? 'Enter a valid email address.' : null), const SizedBox(height: 16), TextFormField(controller: password, autofillHints: const [AutofillHints.password], decoration: InputDecoration(labelText: 'Password', suffixIcon: IconButton(onPressed: () => setState(() => reveal = !reveal), icon: Icon(reveal ? Icons.visibility_off : Icons.visibility), tooltip: reveal ? 'Hide password' : 'Show password')), obscureText: !reveal, validator: (value) => value == null || value.isEmpty ? 'Enter your password.' : null), if (widget.session.error != null) ...[const SizedBox(height: 16), _ErrorBanner(widget.session.error!)], const SizedBox(height: 24), FilledButton(onPressed: widget.session.loading ? null : () async { if (!form.currentState!.validate()) return; await widget.session.login(email.text.trim(), password.text); }, child: widget.session.loading ? const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2)) : const Text('Sign in')), TextButton(onPressed: widget.session.loading ? null : widget.onRegister, child: const Text('Create a patient account'))]))); }
}

class _RegisterPage extends StatefulWidget { const _RegisterPage({required this.config, required this.session, required this.onBack}); final MobileAppConfig config; final AuthSession session; final VoidCallback onBack; @override State<_RegisterPage> createState() => _RegisterPageState(); }
class _RegisterPageState extends State<_RegisterPage> { final name = TextEditingController(); final email = TextEditingController(); final password = TextEditingController(); final form = GlobalKey<FormState>(); bool accepted = false; @override void dispose() { name.dispose(); email.dispose(); password.dispose(); super.dispose(); } @override Widget build(BuildContext context) => _AuthScaffold(title: 'Create patient account', child: Form(key: form, child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [TextFormField(controller: name, decoration: const InputDecoration(labelText: 'Account holder name'), validator: (value) => value == null || value.trim().length < 2 ? 'Enter your name.' : null), const SizedBox(height: 16), TextFormField(controller: email, decoration: const InputDecoration(labelText: 'Email address'), keyboardType: TextInputType.emailAddress, validator: (value) => value == null || !value.contains('@') ? 'Enter a valid email address.' : null), const SizedBox(height: 16), TextFormField(controller: password, decoration: const InputDecoration(labelText: 'Password'), obscureText: true, validator: (value) => value == null || value.length < 12 ? 'Use at least 12 characters.' : null), CheckboxListTile(value: accepted, onChanged: (value) => setState(() => accepted = value ?? false), contentPadding: EdgeInsets.zero, title: const Text('I accept the terms and privacy notice.'), controlAffinity: ListTileControlAffinity.leading), if (widget.session.error != null) _ErrorBanner(widget.session.error!), const SizedBox(height: 12), FilledButton(onPressed: widget.session.loading || !accepted ? null : () async { if (!form.currentState!.validate()) return; if (await widget.session.register(name.text.trim(), email.text.trim(), password.text)) { if (!mounted) return; ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Registration received. Complete contact verification before signing in.'))); widget.onBack(); } }, child: widget.session.loading ? const SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2)) : const Text('Submit registration')), TextButton(onPressed: widget.session.loading ? null : widget.onBack, child: const Text('Back to sign in'))]))); }
}

class _HomePage extends StatefulWidget { const _HomePage({required this.config, required this.session}); final MobileAppConfig config; final AuthSession session; @override State<_HomePage> createState() => _HomePageState(); }
class _HomePageState extends State<_HomePage> {
  late Future<Map<String, dynamic>> dashboard;
  @override void initState() { super.initState(); dashboard = widget.session.client.request(widget.config.dashboardPath); }
  Future<void> _selectContext() async {
    try {
      final result = await widget.session.client.contexts();
      final raw = result['data']?['contexts'];
      final contexts = raw is List ? raw.whereType<Map>().map((item) => Map<String, dynamic>.from(item)).toList() : <Map<String, dynamic>>[];
      if (!mounted) return;
      final selected = await showModalBottomSheet<Map<String, dynamic>>(context: context, builder: (sheetContext) => SafeArea(child: ListView(shrinkWrap: true, children: [const ListTile(title: Text('Choose patient context')), ...contexts.map((item) => ListTile(title: Text(item['patient_id']?.toString() ?? 'Patient'), subtitle: Text(item['tenant_id']?.toString() ?? 'Hospital context'), onTap: () => Navigator.pop(sheetContext, item)))])));
      if (selected == null) return;
      await widget.session.client.setContext(tenantId: selected['tenant_id'].toString());
      if (mounted) setState(() => dashboard = widget.session.client.request(widget.config.dashboardPath));
    } catch (exception) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Context could not be changed: $exception')));
    }
  }
  @override Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(widget.config.title), actions: [IconButton(onPressed: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => HospitalDirectoryPage(session: widget.session))), icon: const Icon(Icons.local_hospital_outlined), tooltip: 'Hospital directory'), IconButton(onPressed: _selectContext, icon: const Icon(Icons.account_tree_outlined), tooltip: 'Change patient context'), IconButton(onPressed: () => widget.session.logout(), icon: const Icon(Icons.logout), tooltip: 'Sign out')]),
    body: RefreshIndicator(onRefresh: () async { setState(() => dashboard = widget.session.client.request(widget.config.dashboardPath)); await dashboard; }, child: FutureBuilder<Map<String, dynamic>>(
      future: dashboard,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
        if (snapshot.hasError) return ListView(padding: const EdgeInsets.all(24), children: [Text('Unable to load authorized data.', style: Theme.of(context).textTheme.titleLarge), const SizedBox(height: 8), Text(snapshot.error.toString()), const SizedBox(height: 16), const Text('No clinical or operational data is fabricated by this app.')]);
        final data = snapshot.data?['data'] is Map ? Map<String, dynamic>.from(snapshot.data!['data'] as Map) : <String, dynamic>{};
        final patientDashboard = PatientDashboard.fromJson(data);
        const labels = <String, String>{'profile': 'Profile', 'appointments': 'Appointments', 'opd_queue': 'OPD queue', 'medical_records': 'Released medical records', 'prescriptions': 'Prescriptions', 'medication_reminders': 'Medication reminders', 'laboratory': 'Laboratory', 'radiology': 'Radiology', 'admission': 'Admission', 'billing': 'Billing', 'payments': 'Payments', 'notifications': 'Notifications', 'quick_actions': 'Quick actions'};
        final keys = labels.keys.where(patientDashboard.sections.containsKey).toList();
        return ListView(padding: const EdgeInsets.all(24), children: [
          Text('Welcome, ${widget.session.user?['name'] ?? 'Patient'}', style: Theme.of(context).textTheme.headlineSmall),
          const SizedBox(height: 8),
          const Text('Only released and authorized information appears here.'),
          const SizedBox(height: 4),
          Text('Pull to refresh. Context changes clear this dashboard before the next request.', style: Theme.of(context).textTheme.bodySmall),
          const SizedBox(height: 20),
          ...keys.map((key) => _DashboardSectionCard(title: labels[key]!, section: patientDashboard.sections[key]!)),
        ]);
      },
    )),
  );
}

class _DashboardSectionCard extends StatelessWidget {
  const _DashboardSectionCard({required this.title, required this.section});
  final String title;
  final DashboardSection section;
  @override Widget build(BuildContext context) {
    final (icon, label) = switch (section.state) {
      'available' => (Icons.check_circle_outline, 'Available'),
      'empty' => (Icons.inbox_outlined, 'No released or authorized records'),
      'not_authorized' => (Icons.lock_outline, 'Not authorized for this account'),
      'not_enabled' => (Icons.settings_outlined, 'Not enabled by the hospital'),
      _ => (Icons.cloud_off_outlined, 'Temporarily unavailable'),
    };
    return Card(child: ListTile(leading: Icon(icon), title: Text(title), subtitle: Text(label), trailing: section.available ? const Icon(Icons.chevron_right) : null));
  }
}

class _AuthScaffold extends StatelessWidget { const _AuthScaffold({required this.title, required this.child}); final String title; final Widget child; @override Widget build(BuildContext context) => Scaffold(body: SafeArea(child: Center(child: SingleChildScrollView(padding: const EdgeInsets.all(24), child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 440), child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [const Icon(Icons.local_hospital, size: 56, color: Color(0xff0d9488)), const SizedBox(height: 16), Text(title, style: Theme.of(context).textTheme.headlineMedium), const SizedBox(height: 24), child]))))); }
class _ErrorBanner extends StatelessWidget { const _ErrorBanner(this.message); final String message; @override Widget build(BuildContext context) => Container(padding: const EdgeInsets.all(12), decoration: BoxDecoration(color: Theme.of(context).colorScheme.errorContainer, borderRadius: BorderRadius.circular(10)), child: Text(message, style: TextStyle(color: Theme.of(context).colorScheme.onErrorContainer))); }
class _LoadingPage extends StatelessWidget { const _LoadingPage(); @override Widget build(BuildContext context) => const Scaffold(body: Center(child: CircularProgressIndicator())); }
