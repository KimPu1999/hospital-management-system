import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'api_client.dart';
import 'auth_session.dart';
import 'models.dart';

class MedicoreApp extends StatefulWidget {
  const MedicoreApp({super.key, required this.config});
  final MobileAppConfig config;
  @override State<MedicoreApp> createState() => _MedicoreAppState();
}

class _MedicoreAppState extends State<MedicoreApp> {
  late final AuthSession session = AuthSession(MedicoreApiClient(storage: const FlutterSecureStorage(), tokenKey: widget.config.tokenKey, baseUrl: widget.config.apiBaseUrl));
  @override void initState() { super.initState(); session.restore(); }
  @override void dispose() { session.dispose(); super.dispose(); }
  @override Widget build(BuildContext context) => AnimatedBuilder(animation: session, builder: (_, __) => MaterialApp(title: widget.config.title, debugShowCheckedModeBanner: false, theme: ThemeData(useMaterial3: true, colorSchemeSeed: const Color(0xff0d9488), brightness: Brightness.light), darkTheme: ThemeData(useMaterial3: true, colorSchemeSeed: const Color(0xff0d9488), brightness: Brightness.dark), home: session.loading ? const _LoadingPage() : session.signedIn ? _HomePage(config: widget.config, session: session) : _LoginPage(config: widget.config, session: session)));
}

class _LoginPage extends StatefulWidget { const _LoginPage({required this.config, required this.session}); final MobileAppConfig config; final AuthSession session; @override State<_LoginPage> createState() => _LoginPageState(); }
class _LoginPageState extends State<_LoginPage> { final email = TextEditingController(); final password = TextEditingController(); final form = GlobalKey<FormState>(); @override void dispose(){email.dispose(); password.dispose(); super.dispose();} @override Widget build(BuildContext context) => Scaffold(body: SafeArea(child: Center(child: SingleChildScrollView(padding: const EdgeInsets.all(24), child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 420), child: Form(key: form, child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [Text(widget.config.title, style: Theme.of(context).textTheme.headlineMedium), const SizedBox(height: 8), Text('Secure sign in for authorized ${widget.config.role.toLowerCase()} access.'), const SizedBox(height: 28), TextFormField(controller: email, decoration: const InputDecoration(labelText: 'Email', border: OutlineInputBorder()), keyboardType: TextInputType.emailAddress, validator: (value) => value == null || !value.contains('@') ? 'Enter a valid email.' : null), const SizedBox(height: 16), TextFormField(controller: password, decoration: const InputDecoration(labelText: 'Password', border: OutlineInputBorder()), obscureText: true, validator: (value) => value == null || value.isEmpty ? 'Enter your password.' : null), if (widget.session.error != null) ...[const SizedBox(height: 16), Text(widget.session.error!, style: TextStyle(color: Theme.of(context).colorScheme.error))], const SizedBox(height: 24), FilledButton(onPressed: widget.session.loading ? null : () async { if (!form.currentState!.validate()) return; await widget.session.login(email.text.trim(), password.text); }, child: widget.session.loading ? const CircularProgressIndicator() : const Text('Sign in'))])))))); }
}

class _HomePage extends StatefulWidget { const _HomePage({required this.config, required this.session}); final MobileAppConfig config; final AuthSession session; @override State<_HomePage> createState() => _HomePageState(); }
class _HomePageState extends State<_HomePage> { late Future<Map<String, dynamic>> dashboard; @override void initState(){super.initState(); dashboard=widget.session.client.request(widget.config.dashboardPath);} @override Widget build(BuildContext context) => Scaffold(appBar: AppBar(title: Text(widget.config.title), actions: [IconButton(onPressed: () => widget.session.logout(), icon: const Icon(Icons.logout), tooltip: 'Sign out')]), body: RefreshIndicator(onRefresh: () async => setState(() { dashboard=widget.session.client.request(widget.config.dashboardPath); }), child: FutureBuilder<Map<String, dynamic>>(future: dashboard, builder: (context, snapshot) { if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator()); if (snapshot.hasError) return ListView(padding: const EdgeInsets.all(24), children: [Text('Unable to load authorized data.', style: Theme.of(context).textTheme.titleLarge), const SizedBox(height: 8), Text(snapshot.error.toString()), const SizedBox(height: 16), const Text('No clinical or operational data is fabricated by this app.')]); final data=snapshot.data?['data']; return ListView(padding: const EdgeInsets.all(24), children: [Text('Welcome, ${widget.session.user?['name'] ?? widget.config.role}', style: Theme.of(context).textTheme.headlineSmall), const SizedBox(height: 16), Card(child: Padding(padding: const EdgeInsets.all(16), child: Text(data == null ? 'The service returned no dashboard data.' : data.toString())))]); })); }
}
class _LoadingPage extends StatelessWidget { const _LoadingPage(); @override Widget build(BuildContext context) => const Scaffold(body: Center(child: CircularProgressIndicator())); }
