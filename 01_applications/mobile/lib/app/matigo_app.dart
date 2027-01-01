import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../features/home/presentation/home_page.dart';

class MatigoApp extends StatelessWidget {
  const MatigoApp({super.key});

  static final GoRouter _router = GoRouter(
    routes: [
      GoRoute(path: '/', builder: (context, state) => const HomePage()),
    ],
  );

  @override
  Widget build(BuildContext context) {
    const forest = Color(0xFF04130E);
    const emerald = Color(0xFF10B981);
    const ivory = Color(0xFFF5F1E6);

    return MaterialApp.router(
      title: 'MATIGO',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(seedColor: emerald, brightness: Brightness.light),
        scaffoldBackgroundColor: ivory,
        appBarTheme: const AppBarTheme(backgroundColor: forest, foregroundColor: ivory),
      ),
      routerConfig: _router,
    );
  }
}
