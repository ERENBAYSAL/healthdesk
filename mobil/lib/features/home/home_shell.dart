import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/l10n.dart';
import '../../core/providers.dart';
import '../../core/session.dart';
import '../../widgets/glass_bar.dart';
import '../../widgets/ui.dart';
import '../appointments/appointments_tab.dart';
import '../booking/booking_screen.dart';
import 'health_tab.dart';
import 'panel_tab.dart';
import 'profile_tab.dart';

class HomeShell extends ConsumerStatefulWidget {
  const HomeShell({super.key});

  @override
  ConsumerState<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends ConsumerState<HomeShell> {
  int _index = 0;

  void _openTab(int index) => setState(() => _index = index);

  @override
  Widget build(BuildContext context) {
    // Kayitli oturumu sunucuya sordurur; token gecersizse otomatik cikis yapilir.
    ref.watch(meProvider);

    // Sunucu "gecici sifreyle girildi" diyorsa (uygulama yeniden acilmis olsa bile) profil sekmesinde uyari gosterilir.
    ref.listen<AsyncValue<AppUser>>(meProvider, (previous, next) {
      final user = next.valueOrNull;
      if (user != null) {
        ref.read(sessionProvider.notifier).syncMustChange(user.mustChangePassword);
      }
    });

    return Scaffold(
      // Sayfalar cam menünün altından akar; her sayfa altta menü kadar boşluk bırakır.
      extendBody: true,
      body: IndexedStack(
        index: _index,
        children: [
          PanelTab(onOpenTab: _openTab),
          const AppointmentsTab(),
          const HealthTab(),
          const ProfileTab(),
        ],
      ),
      bottomNavigationBar: GlassBar(
        selected: _index,
        onSelected: _openTab,
        actionIcon: Icons.add,
        actionLabel: context.t('nav.book_appointment'),
        onAction: () => openPage<void>(context, const BookingScreen()),
        items: [
          GlassBarItem(icon: Icons.home_outlined, selectedIcon: Icons.home, label: context.t('nav.panel')),
          GlassBarItem(icon: Icons.event_outlined, selectedIcon: Icons.event, label: context.t('nav.appointments')),
          GlassBarItem(icon: Icons.favorite_outline, selectedIcon: Icons.favorite, label: context.t('mobile.health_tab')),
          GlassBarItem(icon: Icons.person_outline, selectedIcon: Icons.person, label: context.t('nav.profile')),
        ],
      ),
    );
  }
}
