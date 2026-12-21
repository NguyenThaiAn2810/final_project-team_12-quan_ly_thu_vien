# H?p nh?t main m?i v?o ph?n A ? 21/12/2026

## Tr?ng th?i tr??c h?p nh?t

- A: `4c591797aa6f1a0759768f727e2ba8a49655e52c`; main tr??c: `f3027899b9d1e4d79388c34b546751d32de62cd5`; main m?i: `7761dfd2202604094bcb8c72ed14af6477dba08b`.
- Merge-base l? `74c3d5ef7c78b2963ef340270b9ba2e4b73c609a`; A ahead5/behind1. PR #1 Draft, mergeable=false/dirty, ch?a c? review/comment.
- Fetch x?c nh?n remote main non-fast-forward; commit m?i c? c?ng parent baseline v?i commit c?, kh?ng k? th?a commit main c?. ??y l? thay l?ch s? main, kh?ng ph?i A m?t commit. Kh?ng suy ?o?n ng??i th?c hi?n ho?c ??ng c? t? graph.
- So tree main m?i v?i main c?: ch? b?n file categories thay ??i (controller/model b? b?, hai view th?nh placeholder). To?n b? file chung c?n l?i b?ng baseline c?.
- Working tree s?ch tr??c thao t?c. Backup local `backup/a-pre-main-20261221-160803`; nh?nh th? `integration/a-main-20261221-160803`. File ignored ch?a credential/DB/runtime kh?ng s?a v? kh?ng ??a v?o Git.

## 19 conflict v? quy?t ??nh theo ch?c n?ng

18 add/add v? 1 content conflict (`db.php`) do hai nh?nh c?ng th?m/ch?nh codebase sau baseline. ?? ??i chi?u t?ng file v?i main c?/m?i tr??c khi gi?i quy?t. K?t qu? gi? implementation A ? c?c file d??i ??y v? main m?i l? b?n khung c?, kh?ng c? ch?c n?ng chung m?i c?n ch?p v?o. Kh?ng d?ng l?a ch?n ours/theirs to?n merge.

| File | C?ch gi?i quy?t |
|---|---|
| `.gitignore` | Gi? lo?i tr? SMTP credential, DB local, runtime, log v? avatar c? nh?n. |
| `README.md` | Gi? li?n k?t t?i li?u nghi?m thu v? ch?c n?ng A; n?i dung chung main ?? c? ??y ??. |
| `database/schema.sql` | Gi? auth_version; c?c b?ng, c?t v? FK c?n l?i gi?ng main; kh?ng thay seed. |
| `docs/CONVENTIONS.md` | Gi? h?p ??ng session, CSRF v? migration; quy ??c g?c gi?ng main. |
| `final-api/app/common/auth.php` | Gi? strict session, rotate/logout, CSRF, role v? thu h?i phi?n b?ng auth_version. |
| `final-api/app/common/db.php` | Gi? PDO/config server acceptance ri?ng v? ignore exception arguments; c?u h?nh m?c ??nh kh?ng ??i. |
| `final-frontend/index.html` | Gi? no-referrer ?? URL k?ch ho?t kh?ng l? qua Referer. |
| `final-frontend/src/App.vue` | Gi? kh?i t?o session, tr?ng th?i loading/error v? route guard ho?n ch?nh c?a A. |
| `final-frontend/src/components/AppHeader.vue` | Gi? menu theo role, logout th?t, avatar/t?n c?p nh?t v? keyboard behavior. |
| `final-frontend/src/router/authRoutes.js` | Gi? login/register/activate/forgot/profile/home v? metadata role; main m?i ch? c? khung. |
| `final-frontend/src/router/index.js` | Gi? guard async v? x? l? 401/403; catalogRoutes/loanRoutes kh?ng ??i. |
| `final-frontend/src/services/api.js` | Gi? CSRF, multipart avatar, cookie, error contract v? x? l? l?i ph?n quy?n. |
| `final-frontend/src/stores/auth.js` | Gi? login/logout, session restore v? ch?ng response c? ghi ?? state. |
| `final-frontend/src/views/auth/AdminHomeView.vue` | Gi? home Admin n?i ??ng No8/No9 v? ??nh d?u c?c ph? thu?c B/C. |
| `final-frontend/src/views/auth/LoginView.vue` | Gi? ??ng nh?p th?t, validation/loading v? li?n k?t ??ng k?/qu?n m?t kh?u. |
| `final-frontend/src/views/auth/UserHomeView.vue` | Gi? home User v? route h? s?; kh?ng tri?n khai No13/18 thay C. |
| `final-frontend/src/views/categories/CategoryCreateView.vue` | Gi? No3 c? s?n t? l?ch s? A tr??c t?ch h?p, tr?nh thay b?ng placeholder main; blob gi?ng B m?i. |
| `final-frontend/src/views/categories/CategoryListView.vue` | Gi? No2 c? s?n t? l?ch s? A tr??c t?ch h?p, tr?nh thay b?ng placeholder main; blob gi?ng B m?i. |
| `final-frontend/vite.config.js` | Gi? proxy avatar; API proxy v? c?u h?nh build c?n l?i gi?ng main. |

C?c file t? h?p nh?t kh?ng conflict ???c ki?m tra l?i: `api.php` gi? logging an to?n/same-origin; seed, package.json/lock, CSS, catalogRoutes/loanRoutes gi? nguy?n. Kh?ng ??i DB ?ang ph?t tri?n ho?c import seed. To?n b? tree tracked tr??c ??t n?y ???c b?o to?n byte-for-byte sau gi?i quy?t source; ch? th?m b?o c?o ? b??c ch?t merge.

## ??i chi?u B ? kh?ng merge nh?nh B

`feat/b-categories` t?i `833e5c3104f74f168e202f6685841f7c267192fe` c? ??ng b?n file No2?No3 so v?i main m?i. So v?i A c?:

| File | Kh?c bi?t |
|---|---|
| controller/categories.php | A th?m ??ng m?t d?ng `if ($method !== 'GET') auth_require_csrf();` sau `require_admin()`; B ch?a c? ki?m tra CSRF ghi. |
| model/category.php | Blob gi?ng h?t; nghi?p v? SQL/validation kh?ng kh?c. |
| CategoryCreateView.vue | Blob gi?ng h?t; API v? validation ph?a UI kh?ng kh?c. |
| CategoryListView.vue | Blob gi?ng h?t; t?m ki?m/ph?n trang/x?a kh?ng kh?c. |

Gi? code No2?No3 ?? c? t? parent A, kh?ng cherry-pick/merge B m?i, kh?ng thay ??c t? c?a B. CSRF l? ?i?m B c?n gi? khi gh?p sau n?y. GitHub hi?n ch?a c? PR ri?ng No2?No3; kh?ng c? nh?nh C v? ch?a c? No10/13/18. Reviewer B do ng??i d?ng x?c ??nh l? `dtai168`; ch? y?u c?u review khi SMTP th?t v? h?i quy ??t.

## Ki?m ch?ng

Merge gi? hai parent A c? v? main m?i, kh?ng rebase/force push. K?t qu? h?i quy, ancestor v? tr?ng th?i GitHub sau push ???c c?p nh?t trong acceptance-report.md/test-report.md c?ng acceptance-summary.json. Ch? fast-forward nh?nh A ch?nh th?c sau khi nh?nh th? v??t ki?m ch?ng. Kh?ng s?a main ho?c nh?nh B/C.

## Kết quả nhánh thử

Main mới và A cũ đều là ancestor của merge commit `3b501c4f316b0869ca576a28e7b36ffb28113d7a`. Toàn bộ hồi quy đã chạy lại đạt224 ca/check không cộng trùng. Ngoài báo cáo/evidence, chỉ sửa tests/acceptance/scheduler.ps1 để chờ kết quả Scheduler cuối cùng và lưu FAIL khi lỗi; source sản phẩm, các test còn lại và mọi file B/C giữ nguyên so với A cũ. Chi tiết hai lần false failure trước sửa và ba lượt xác nhận sau sửa nằm ở acceptance-report.md.

## X?c minh GitHub sau push

GitHub API x?c nh?n PR #1 t?i commit m?/b?ng ch?ng `00abcabf32add7a66fd83149432756d022af08aa`: **mergeable=true, mergeable_state=clean, draft=true**; base main gi? `7761dfd2202604094bcb8c72ed14af6477dba08b`. Nh?nh A ???c fast-forward t? nh?nh th? r?i push b?nh th??ng. Main/B kh?ng thay ??i. B `dtai168` ?? x?c minh, ch?a y?u c?u review v? BLOCK06 ch?a ho?n t?t. C?c c?p nh?t b?o c?o sau snapshot n?y kh?ng thay m? s?n ph?m ho?c test ?? ki?m ch?ng. Backup local gi? nguy?n; kh?ng force push, approve ho?c merge main.
