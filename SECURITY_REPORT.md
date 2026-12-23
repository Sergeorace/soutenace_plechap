# Rapport d'audit et de sécurisation — Pléchap

**Date** : 2026-12-23 · **Branche** : `security-hardening` (base : `feat/auth-email-password`)
**Périmètre** : API Laravel 13 (`backend/`), app Flutter (`apps/plechap_app`), site vitrine (`apps/plechap_web`), packages partagés. Tests 100 % locaux — aucune action sur la production.

---

## 1. Résumé des risques et état final

| Gravité | Avant | Après |
|---|---|---|
| Critique | 0 | 0 |
| Élevée | 3 (pas de reset mdp, pas d'en-têtes sécu, CORS `*`) | 0 |
| Moyenne | 4 (rate-limit partiel, uploads, logs, env) | 0 |
| Faible | 2 (deps, divers) | 0 |

**Constats forts déjà présents** : ORM/requêtes paramétrées partout, middleware `role:` sur toute la zone `/admin`, montants recalculés côté serveur (`OrderService`), webhook mobile-money avec signature HMAC, hashage bcrypt des mots de passe et des jetons (SHA-256), `.env` hors Git, journal d'audit existant.

**Corrections livrées sur cette branche** :

- `SecurityHeaders` (middleware global) : CSP, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, COOP/CORP, HSTS si HTTPS.
- `config/cors.php` : whitelist stricte via `CORS_ALLOWED_ORIGINS` (localhost:7357/7358 par défaut), `supports_credentials=false`.
- Réinitialisation de mot de passe : `password_reset_tokens` (SHA-256, 30 min, usage unique), `POST /auth/password/forgot|reset` (throttle 5/min), sessions et jetons Sanctum révoqués au reset, écran Flutter `/reset-password` + lien « Mot de passe oublié ? ».
- Observabilité : `security.login_failed` (hash e-mail, jamais le mot de passe), `security.access_denied` (route, IP, rôles requis), `password_reset.requested|failed|completed`.
- Uploads durcis : `App\Support\SecureUpload` — `getimagesize()` réel, extension forcée depuis le MIME (jpg/png/webp), nom UUID, dossier anti-`..` ; appliqué à `/uploads` et `/articles/{id}/photos`.
- Dépendances : `guzzlehttp/guzzle` 8.8.0→8.8.1 (correctif proxy-header, haute), `league/commonmark` 2.10→2.11.1, `guzzlehttp/psr7` 3.7.0 ; `composer audit` et `npm audit` : **0 vulnérabilité**.
- 12 tests `SecurityHardeningTest` (en-têtes, CORS autorisé/interdit, reset complet/invalide/expiré/réutilisé, admin 403/401, upload non-image et `.php`, brute-force login → 429).

---

## 2. Détail des failles corrigées

| # | Gravité | Emplacement | Impact | Correction | Test avant/après |
|---|---|---|---|---|---|
| F1 | Élevée | `AuthController`/`AuthService` | Aucun moyen de récupérer un compte (mot de passe oublié absent) | Endpoints forgot/reset + table `password_reset_tokens` + écran Flutter | Avant : 404. Après : flux complet vérifié par test |
| F2 | Élevée | Toutes les réponses HTTP | Clickjacking, MIME-sniffing, fuite de référent | `SecurityHeaders` global | Avant : aucun en-tête. Après : 7 en-têtes + CSP |
| F3 | Élevée | `config/cors.php` absent | Origine `*` implicite possible | Whitelist `CORS_ALLOWED_ORIGINS` | Avant : non restreint. Après : origine hostile rejetée (test) |
| F4 | Moyenne | `UploadController`, `ArticleController::addPhotos` | Extension client honorée → upload `.php`/faux MIME possible | `SecureUpload` : `getimagesize` + MIME→extension forcée + UUID | Avant : `getClientOriginalExtension()`. Après : 422 sur non-image et `.php` (tests) |
| F5 | Moyenne | `AuthService::loginByEmail`, `EnsureRole` | Aucun trace des attaques | `Log::warning` structuré sans secret | Avant : silencieux. Après : événements `security.*` |
| F6 | Moyenne | Routes auth | Seul OTP était throttlé partiellement | `throttle:5,1` sur forgot/reset (login déjà 10/min) | Test : 11ᵉ login → 429 |
| F7 | Faible | `composer.lock` | 2 CVE (guzzle proxy-header, commonmark DoS) | `composer update` ciblé | `composer audit` : 0 |

---

## 3. Exigences — tableau des 27

| # | Exigence | Statut | Preuve |
|---|---|---|---|
| 1 | Clés API côté serveur | **Fait** | Aucun secret client ; S3/Reverb côté backend ; scan historique propre |
| 2 | Variables d'environnement | **Partiel** | `.env.example` sans secrets, `.env` ignoré ; validation au boot non ajoutée (recommandé `env()` critiques + check `/up`) |
| 3 | Fichiers exposés | **Fait** | `.env`, `.git` non trackés ; uploads UUID non exécutables sur S3 ; `public/` ne contient que build |
| 4 | Scan historique Git | **Fait** | `git grep` sur les 56 commits, toutes branches : aucun secret trouvé (gitleaks non installé — scan manuel équivalent) |
| 5 | Révoquer clés compromises | **N/A** | Aucune clé compromise trouvée ; si trouvé un jour : procédure = rotation `.env` + `php artisan key:generate` + restart workers + `config:clear` |
| 6 | Auth réelle serveur | **Fait** | Sanctum + bcrypt + inscription/connexion/déconnexion + **reset mdp** (nouveau) |
| 7 | Hachage mots de passe | **Fait** | `Hash::make` → bcrypt (`BCRYPT_ROUNDS=12`) ; jetons SHA-256 ; OTP hashé |
| 8 | Cookies de session | **N/A** | API stateless Bearer (pas de cookie de session) ; Sanctum stateful non utilisé par l'app mobile |
| 9 | CSRF | **N/A** | Auth par en-tête `Authorization` (pas de cookie) → CSRF non applicable ; `supports_credentials=false` |
| 10 | Liens reset expirants | **Fait** | Code 10 caractères aléatoire, SHA-256 en base, 30 min, `utilise_le` usage unique, sessions révoquées |
| 11 | Routes admin verrouillées | **Fait** | `role:` middleware + tests 403/401 ; `authorizeBoutique` côté serveur (IDOR couvert par tests existants Phase*) |
| 12 | Base de données | **Partiel** | PostgreSQL local non exposé (127.0.0.1:55432) ; RLS non utilisé (app-level) ; **action prod requise** : creds dédiés + réseau privé |
| 13 | Requêtes paramétrées | **Fait** | Eloquent/Query Builder uniquement ; un `whereRaw` avec binding (pas d'interpolation) |
| 14 | Validation serveur | **Fait** | `FormRequest`/`validate()` sur les endpoints audités ; allowlist de champs |
| 15 | XSS | **Fait** | Blade `{{ }}` échappé partout ; API JSON (pas de HTML injecté) ; CSP ajoutée ; Flutter `Text` échappe par défaut |
| 16 | Uploads | **Fait** | Whitelist mime + taille 5 Mo + `getimagesize` + UUID + S3 non-exécutable |
| 17 | Prix/paiements serveur | **Fait** | Totaux recalculés (`OrderService`) ; webhook HMAC `X-Signature` ; idempotence paiement existante |
| 18 | HTTPS/HSTS | **Partiel** | HSTS émis si `secure()` ; **action infra** : TLS + redirection 443 côté hébergeur/LB |
| 19 | Rate limiting | **Fait** | Throttle routes auth (5–30/min), OTP, photos, webhook ; test 429 |
| 20 | CORS | **Fait** | Whitelist env, pas de `*`, credentials off |
| 21 | En-têtes sécurité | **Fait** | CSP/XCTO/XFO/Referrer/Permissions/frame-ancestors (middleware + test) |
| 22 | Debug prod | **Partiel** | `shouldRenderJsonWhen` JSON propre ; **action** : `APP_DEBUG=false` + `APP_ENV=production` en prod |
| 23 | Logs suspects | **Partiel** | `security.login_failed`, `security.access_denied`, `password_reset.*`, `JournalAudit` ; **recommandé** : alerte externe (Sentry/mail) sur `security.*` |
| 24 | Dépendances vulnérables | **Fait** | `composer audit` 0, `npm audit` 0 après correctifs |
| 25 | Paquets inutilisés | **Partiel** | Non supprimés (risque de casse) ; `optionalDependencies @laravel/multiplex` à évaluer au prochain sprint |
| 26 | Audit OWASP Top 10 | **Fait** | Ce rapport + tests ; voir §4 |
| 27 | Tests des protections | **Fait** | `SecurityHardeningTest` 12/12 + suite existante 143/143 |

---

## 4. Audit OWASP Top 10 (résumé)

- **A01 Contrôle d'accès** : rôles serveur + `authorizeBoutique` ; logs de refus ajoutés. ✔
- **A02 Crypto** : bcrypt/SHA-256 ; secrets en env. ✔
- **A03 Injection** : ORM paramétré ; un `whereRaw` avec binding. ✔
- **A04 Conception** : reset token hashé/usage unique ; webhook HMAC. ✔
- **A05 Config** : CORS whitelist, en-têtes, debug à forcer en prod. ⚠ partiel
- **A06 Composants vulnérables** : audits propres. ✔
- **A07 Auth** : reset implémenté, throttles, révocation sessions au reset. ✔
- **A08 Intégrité** : webhook signé ; pas de désérialisation non sûre. ✔
- **A09 Logs** : `security.*` + `JournalAudit` ; alerte externe restante. ⚠
- **A10 SSRF** : pas de fetch d'URL utilisateur ; SMS/mail gateways configurés serveur. ✔

---

## 5. Actions restantes (côté toi / infra)

1. **Production** : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, `CORS_ALLOWED_ORIGINS=https://app.plechap…`, `SANCTUM_STATEFUL_DOMAINS` si SPA.
2. **TLS** : certificat + redirection HTTPS + HSTS (l'app émet déjà HSTS si `secure()`).
3. **Base** : utilisateur DB dédié moindre privilège, pas de superuser applicatif, pas d'exposition réseau.
4. **Secrets** : générer `APP_KEY` prod (`php artisan key:generate`), `REVERB_APP_SECRET`, clés S3 — jamais commitées.
5. **Alerting** : brancher les logs `security.*` vers un canal d'alerte (Sentry, e-mail ops).
6. **Sauvegarde** : `pg_dump` pré-migration local effectué (`backups/plechap_pre_security.sql`, 2,2 Mo) — prévoir la même chose en prod.

## 6. Risques résiduels acceptés

- CSP autorise `'unsafe-inline'` en `script-src`/`style-src` car les pages Blade internes (suivi, partage) utilisent du JS/CSS inline — à durcir avec des nonces CSP en V2.
- `Permissions-Policy geolocation=(self)` reste nécessaire au suivi livreur.
- Rate limiting en mémoire/driver par défaut — en multi-instance, passer à Redis (`RATE_LIMIT_STORE`).
- Scan secrets manuel (gitleaks absent de la machine) — refaire avec `gitleaks` en CI.
- E-mail de reset en `MAIL_MAILER=log` en local ; configurer un vrai mailer (SMTP/SES) en prod.
