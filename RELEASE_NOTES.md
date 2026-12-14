# Release notes

Tento ZIP je očištěný pro GitHub.

Odstraněno:
- db.php
- test_db.php
- fix_*.php z web rootu
- původní install_done.php z web rootu
- zastaralé ui_premium.css / ui_enhancements.js

Přidáno:
- db.example.php
- README.md
- LICENSE
- SECURITY.md
- .gitignore
- migrations/

Bezpečnostní scan:
- žádné původní databázové heslo nenalezeno
- žádný původní databázový host nenalezen
- žádný původní databázový uživatel nenalezen

Soubory:
.gitignore
LICENSE
README.md
SECURITY.md
api/_common.php
api/_izs_helpers.php
api/accept_call.php
api/assign_unit.php
api/bot_call_tick.php
api/bot_tick.php
api/change_role.php
api/decide_transport.php
api/end_shift.php
api/evaluate_call.php
api/finish_case.php
api/get_state.php
api/lock_case.php
api/pause_shift.php
api/player_login.php
api/player_ping.php
api/request_service.php
api/resume_shift.php
api/set_call_load.php
api/set_difficulty.php
api/set_speed.php
api/start_shift.php
api/tick.php
api/unlock_case.php
api/update_unit_status.php
assets/css/map_view.css
assets/css/safe_ui_extras.css
assets/css/style.css
assets/img/ambulance_doctor.svg
assets/img/ambulance_yellow.svg
assets/img/helicopter_lzzs.svg
assets/img/rv_car.svg
assets/js/app.js
assets/js/map_view.js
assets/js/safe_ui_extras.js
data/hzs_msk_stanice.csv
data/pcr_msk_stanice.csv
data/stanice_vozidla_msk.csv
db.example.php
index.php
map_view.php
migrations/000_install_schema.php
migrations/010_migrate_realism_msk.php
migrations/020_migrate_izs_multiplayer.php
migrations/030_migrate_shift_controls.php
migrations/040_migrate_izs_realism_update2.php
migrations/050_migrate_transport_decision.php
migrations/060_import_izs_real_stations.php
migrations/README.md
