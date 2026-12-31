import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'storage.dart';

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    this.mustChangePassword = false,
  });

  final int id;
  final String name;
  final String email;
  final String role;

  /// Sunucu: hesap gecici sifreyle girildi ve kendi sifresi henuz belirlenmedi.
  final bool mustChangePassword;

  factory AppUser.fromJson(Map<String, dynamic> json) => AppUser(
        id: (json['id'] as num).toInt(),
        name: '${json['name'] ?? ''}',
        email: '${json['email'] ?? ''}',
        role: '${json['role'] ?? 'patient'}',
        mustChangePassword: json['must_change_password'] == true,
      );
}

class Session {
  const Session({this.token, this.user, this.mustChangePassword = false});

  final String? token;
  final AppUser? user;
  final bool mustChangePassword;

  bool get isSignedIn => token != null;
}

class SessionController extends StateNotifier<Session> {
  SessionController(this._storage, Session initial) : super(initial);

  final AppStorage _storage;

  Future<void> signIn({required String token, required AppUser user, bool mustChangePassword = false}) async {
    await _storage.saveToken(token);
    state = Session(token: token, user: user, mustChangePassword: mustChangePassword);
  }

  void setUser(AppUser user) {
    state = Session(token: state.token, user: user, mustChangePassword: state.mustChangePassword);
  }

  /// Kullanici kendi sifresini belirleyince gecici sifre uyarisi kalkar.
  void markPasswordChanged() {
    state = Session(token: state.token, user: state.user, mustChangePassword: false);
  }

  /// Sunucu "gecici sifre" diyorsa uyari acilir; yalnizca acilir, kendiliginden kapanmaz.
  void syncMustChange(bool value) {
    if (value && !state.mustChangePassword) {
      state = Session(token: state.token, user: state.user, mustChangePassword: true);
    }
  }

  Future<void> signOut() async {
    await _storage.clearToken();
    state = const Session();
  }
}
