import 'package:flutter/material.dart';

class HomePage extends StatelessWidget {
  const HomePage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('MATIGO')),
      body: const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.inventory_2_outlined, size: 64, color: Color(0xFF064E3B)),
              SizedBox(height: 20),
              Text('MATIGO Mobile', style: TextStyle(fontSize: 28, fontWeight: FontWeight.w700)),
              SizedBox(height: 8),
              Text('Socle mobile initialisé. Les écrans métier seront intégrés à partir des maquettes validées.'),
            ],
          ),
        ),
      ),
    );
  }
}
