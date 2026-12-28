# Test report T5 phần A — Linux

Ngày 28/12/2026 · Chi tiết nghiệm thu: [t5-integration-report.md](t5-integration-report.md).

## Ma trận cuối

| Suite / lệnh | PASS | FAIL | Ghi chú |
|---|---:|---:|---|
| `tests/member-a-api.php` | 92 | 0 | No9/No10/No16/Forgot/Batch bổ sung; Mailpit + DB fixture |
| `tests/auth-api.php` | 37 | 0 | Auth, session, role, CSRF |
| `tests/registration-api.php` | 58 | 0 | No14/No15, avatar, expiry, rate limit |
| PHP lint `final-api`, `database`, `tests` | 40 | 0 | PHP 8.6.1 app-local |
| `tests/auth-store.mjs` | 8 | 0 | Cache, concurrent request, stale response, logout |
| `tests/member-a-ui.mjs` | 15 | 0 | Memory router + SSR/UI assertions |
| `tests/registration-render.mjs` | 5 | 0 | Registration/activation SSR |
| `tests/profile-validation.mjs` | 8 | 0 | Tám thông báo No16 phía Vue |
| `tests/acceptance/batch.php` | 13 | 0 | dry-run mặc định, apply, lock, avatar, log |
| `tests/acceptance/error-logging.php` | 1 | 0 | Không lộ fixture secret |
| OPAC shell checks | 4 | 0 | guest list/detail/filter/invalid filter |
| `npm ci && npm run build` | PASS | — | Vite production build |
| `database/migrate-member-a.php` | PASS | — | idempotent trên DB acceptance |
| Browser Chromium | PASS | — | `/login`, `/books`, 1366/768/390, filter/detail, không page error |

API matrix được chạy bằng:

```bash
python3 tests/acceptance/run-matrix.py \
  --php "$PWD/.runtime/ubuntu/bin/php" \
  --base http://127.0.0.1:8086 \
  --name linux-t5-20261228-final2
```

Kết quả lưu ở `.runtime/acceptance/linux-t5-20261228-final2-results.json` (ignored).

## T5 review và giới hạn C

`tests/acceptance/t5-review.php` cho phần A đạt:

- `A-reset-race: PASS`
- `A-roles: PASS`
- `A-batch-http: PASS`

Khi chạy toàn bộ review, sáu assertion C fail trên bản Dev hiện tại: duplicate borrow, overdue borrow và bốn nhóm `overdue_group`. Đây là phần C chưa ghép từ `origin/feat/t5-my-loans-dashboard` (`50c6f03`), không đổi kỳ vọng để che kết quả và không tính vào PASS của A.

## Môi trường và giới hạn

- PHP 8.6.1 app-local; MySQL 8.4.13 loopback `3317`; Mailpit loopback `1025/8025`; Node 26.14.0/npm 11.21.3.
- Không chạy SMTP Internet, Scheduler thật hoặc Apache production E2E trong đợt Linux này.
- Không push, approve, merge hoặc đăng GitHub.
