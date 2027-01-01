# Prompt cho C — Hoàn thiện ngay phần lưu thông, No18 và Dashboard

Sao chép toàn bộ nội dung trong phần dưới vào OMP của thành viên C.

---

Bạn đang hỗ trợ **thành viên C — Nguyễn Thái An (GitHub: NguyenThaiAn2810)** của nhóm 12. **Bắt đầu xử lý ngay và hoàn thiện phần bắt buộc của C trong lượt làm việc này.** Đọc mã, sửa, kiểm thử, commit/push nhánh C và tạo/cập nhật PR vào Dev kèm bằng chứng. Không dừng ở kế hoạch hoặc báo “đã có mã trên nhánh riêng”.

Repository: https://github.com/NguyenThaiAn2810/final_project-team_12-quan_ly_thu_vien

Các đường dẫn tài liệu/test bên dưới tính từ gốc repository trên ref được chỉ rõ. SHA rút gọn A `12c8be7` luôn chỉ commit đầy đủ `12c8be77158f80c059b6832be26924de1566c6b3`; dùng full SHA khi tạo bản ghép thử và ghi bằng chứng.

## 1. Phạm vi và điểm xuất phát

- C chịu trách nhiệm trọn DB → PHP/API → Vue → test → tài liệu cho **No11, No12, No13, No18 và Dashboard Admin**, cùng quy định mượn/gia hạn dùng chung. Popup No13 là NC tùy chọn, ưu tiên sau BB.
- Các issue cần xử lý: #7 mượn trùng, #8 mượn khi còn quá hạn, #9 bốn nhóm lọc quá hạn, #10 Sách của tôi, #11 Dashboard.
- Mốc tham chiếu 01/01/2027: Dev=9c4a348ee2b7ed3413ceb443c7aadc6f331285df; nhánh C feat/t5-my-loans-dashboard=50c6f0327a0c618b83a29db82cf7972d7dcedbe5; PR A #4=12c8be77158f80c059b6832be26924de1566c6b3. Phải fetch và xác minh lại trước khi sửa.
- Đọc AGENTS.md nếu có, README/assigne_list, đặc tả No4, toàn bộ tiêu chí issue #7–#11, docs/member-a/review-member-c.md, test-report.md và tests/acceptance/t5-review.php tại commit A nêu trên.
- Đọc lại No11–13/18 và phần Tổng quan hôm nay để rà đủ BB, kể cả các điểm chưa được ghi thành issue.

## 2. Làm việc ngay, bảo toàn phần đã tích hợp

Kiểm tra local/remote, giữ nguyên công việc chưa commit. Dùng worktree/nhánh tính năng C từ Dev mới nhất và đưa phần C đã có vào theo diff chọn lọc; không merge nguyên nhánh cũ để ghi đè tài khoản/kho sách. Giữ lịch sử, không reset/clean cưỡng bức, không force push, không push trực tiếp Dev/main. Không commit/push, merge, rebase, reset hoặc di chuyển ref `feat/a-t5-home-integration` của A; mọi thử ghép A+C chỉ nằm trên nhánh/worktree thử riêng.

Không chờ PR #4 merge mới bắt đầu. Triển khai trên Dev mới nhất; nếu cần kiểm tra tương thích với A, tạo một worktree tích hợp local ghép đúng A 12c8be7 rồi ghép thay đổi C vào đó. Giữ kết quả trên C+Dev và bản thử A+C riêng, không gọi bản thử là Dev đã nghiệm thu.

Nếu phát hiện PR #16/#17 đã làm đổi base, đối chiếu ảnh hưởng thực tế; không tự merge hoặc tự áp dụng revert. Không tự sửa nghiệp vụ A/B ngoài phần kết nối tối thiểu có giải thích trong PR.

## 3. Ưu tiên 1 — Sửa No11 và quy định mượn (#7, #8)

- Kiểm tra phía server ở bước xác nhận và kiểm tra lại trong transaction trước INSERT: bạn đọc tồn tại/hoạt động, loại và hạn mức theo loan_rules, còn sách, không có phiếu chưa trả cùng đầu sách, không có phiếu chưa trả đã quá hạn.
- Quá hạn là hạn trả trước ngày hôm nay theo ngày server/DB; đến hạn hôm nay vẫn chưa quá hạn.
- Khóa các dòng liên quan theo thứ tự nhất quán, bảo đảm tranh cuốn cuối, hai request mượn trùng và hai request tranh hạn mức không vượt quy định. Rollback đầy đủ nếu bị từ chối.
- Ca bị chặn trả HTTP 409 và thông báo rõ theo hợp đồng API; không tạo phiếu hoặc làm thay đổi tồn.
- Cho phép mượn lại sau khi trả sách cũ nếu các điều kiện khác hợp lệ.
- Dùng logic quy định chung cho No11/12/18; không sao chép các phiên bản kiểm tra lệch nhau.

## 4. Ưu tiên 2 — Hoàn thiện sổ cái No12 (#9)

- UI/API thống nhất trạng thái đang mượn, quá hạn, đã trả; mặc định và sắp xếp theo đặc tả. Lọc tên/ISBN sách, mã/tên/email bạn đọc, khoảng ngày mượn và phân trang 10/20.
- Đủ bốn nhóm quá hạn: **1–3, 4–7, 8–14, trên 14 ngày**; chỉ phiếu chưa trả và thực sự quá hạn.
- Áp dụng cùng điều kiện cho COUNT và SELECT trước phân trang, bảo đảm tổng và danh sách ID đúng trên mọi trang.
- Chốt một tên tham số/giá trị giữa UI, API và test; overdue_group đang là đề xuất. Nếu đổi contract thì cập nhật đồng bộ test và tài liệu, giữ nguyên yêu cầu nghiệp vụ, không nới assert để cho PASS.
- Trả sách có xác nhận; trả lặp không ghi đè hoặc tăng tồn lần hai.
- Gia hạn có xác nhận hạn mới; chỉ phiếu chưa trả, chưa quá hạn, còn lượt theo loan_rules; kiểm tra lại nguyên tử phía server. Giữ chức năng lịch sử No13 theo sách/bạn đọc và số liệu kho của B.

## 5. Ưu tiên 3 — Hoàn thiện và nối No18 (#10)

- Session là nguồn xác định chủ phiếu; không tin user_id từ client. API kiểm tra vai trò, trạng thái tài khoản, phiên và quyền sở hữu ở cả đọc lẫn gia hạn.
- Thẻ tóm tắt: đang mượn/tối đa, số phiếu quá hạn, hạn trả gần nhất; có hướng dẫn khi đang quá hạn.
- Đang mượn sắp hạn trả tăng dần, hiện số lần gia hạn/tối đa và tình trạng. Nút gia hạn chỉ dùng được khi đủ điều kiện; xác nhận hạn mới trước khi gửi.
- Gia hạn kiểm tra CSRF và chủ phiếu trên server; chặn ID của người khác, phiếu đã trả, quá hạn, hết lượt và thao tác đồng thời không hợp lệ. Thành công cập nhật ngay hạn trả/nút/thẻ.
- Lịch sử đã trả sắp ngày trả giảm dần, phân trang **10 dòng**, hiển thị đúng hạn/trả muộn; có loading/lỗi/rỗng.
- Nối đúng menu/router User. Kiểm tra không trùng route No10 của B, không làm hỏng hồ sơ/login/header.

## 6. Ưu tiên 4 — Hoàn thiện Dashboard Admin (#11)

- API chỉ dành cho thủ thư; guest/user bị chặn đúng quyền.
- Thêm dưới menu Home Admin, giữ **tám liên kết** do A phụ trách.
- Bốn thẻ lấy từ DB thật: **đầu sách/tổng số cuốn; đang được mượn; quá hạn; đến hạn trong 3 ngày tới**. Chốt và ghi rõ biên ngày theo đặc tả.
- Thẻ Quá hạn mở sổ cái với bộ lọc đúng. Bảng năm phiếu chưa trả quá hạn lâu nhất gồm bạn đọc, sách, hạn trả, số ngày quá hạn; ít hơn năm thì chỉ hiện dữ liệu có thật.
- Có loading/lỗi/rỗng và responsive; không dùng giá trị cố định, nút chờ hoặc dữ liệu giả làm chức năng.

## 7. Kiểm thử và bằng chứng bắt buộc

Dùng DB/session/SMTP fixture riêng; đọc hướng dẫn chuẩn bị trên đúng nhánh. Xác minh PHP CLI và server HTTP thực sự kết nối fixture trước khi ghi dữ liệu; giữ credential/runtime/upload/log thật ngoài Git.

Bổ sung các kiểm tra có ý nghĩa và chạy lại:

- #7: mượn trùng tuần tự/đồng thời, mượn lại sau trả; #8: quá hạn một ngày, đến hạn hôm nay, phiếu quá hạn đã trả; kiểm tra số phiếu/tồn không đổi khi từ chối.
- Tranh cuốn cuối chỉ một yêu cầu thành công; hai đầu sách tranh hạn mức không vượt max_books; rollback khi lỗi DB.
- #9: biên 3/4, 7/8, 14/15 ngày, phiếu đã trả/chưa đến hạn bị loại, COUNT/ID/phân trang khớp SQL đối chứng động. Không hard-code số lượng 31 hay 2/1/1/1 của fixture cũ.
- No12: trả lặp, gia hạn hợp lệ/sai điều kiện và cạnh tranh thao tác.
- No13: lịch sử theo sách/bạn đọc đúng SQL và cập nhật sau trả; popup nếu làm NC thì kiểm tra riêng.
- No18: guest/admin sai quyền, IDOR đọc/gia hạn, CSRF, phiên bị thu hồi, thẻ/sắp xếp/phân trang/lịch sử và xác nhận gia hạn.
- Dashboard: quyền, bốn số liệu so SQL, biên hạn trả, năm phiếu lâu nhất và link lọc.
- Luồng Vue → PHP → MySQL: tạo bạn đọc → chọn sách → mượn → gia hạn → trả → cập nhật kho/lịch sử/No18/Dashboard; kiểm tra desktop/tablet/mobile và console/network.
- Lint PHP, npm ci/build và bộ hồi quy A/B phù hợp với các tệp dùng chung đã sửa.

Chạy lại tests/acceptance/t5-review.php từ commit A trên bản ghép thử phù hợp. Nếu runner chưa có ở Dev, lấy đúng runner/phụ thuộc từ A vào worktree kiểm thử hoặc theo hướng dẫn fixture; ghi rõ phiên bản test và app, không đưa toàn bộ A vào PR C chỉ để chạy test. Bật phần --t5 khi đủ endpoint và đúng cách dùng của runner. Ghi exit code, PASS/FAIL/BLOCKED theo từng nhóm; không xóa/bỏ qua sáu ca lỗi cũ để tuyên bố hoàn thành.

## 8. Bàn giao có thể review ngay

- Hoàn thành lần lượt các nhóm trên; khi đủ kiểm thử, commit theo phạm vi rõ ràng và push nhánh C. Tạo hoặc cập nhật **một PR phần C vào Dev**; kiểm tra PR hiện có trước để tránh trùng.
- Cập nhật docs/member-c: checklist từng No11–13/18/Dashboard, hợp đồng API, migration nếu có, cách chạy, bảng test kèm SHA/runtime, ca demo và phần NC.
- PR ghi rõ cách xử lý #7–#11, ảnh/chứng cứ giao diện, xung đột đã giải quyết và hồi quy A/B. Nhờ **A — Phan Thanh Dũng** review. Chưa merge thì ghi rõ “đã triển khai/đang chờ review”, không báo đã nghiệm thu Dev.
- Nếu tài khoản GitHub thiếu quyền, tiếp tục hoàn tất code/test/commit local và chuẩn bị PR body; chỉ báo đúng bước publish bị chặn.
- Không tự merge PR hoặc tự đóng #7–#11 chỉ vì code local đạt. C vẫn chịu trách nhiệm theo dõi đến khi A review, nhóm tích hợp và test lại trên Dev.

Nếu có chặn thực sự, ghi chính xác nguyên nhân, lệnh/lỗi đã loại bí mật, phần ảnh hưởng, người cần xử lý và bước tiếp theo; tiếp tục các phần độc lập. Không dùng trạng thái BLOCKED thay cho các việc có thể tự xử lý và không tuyên bố toàn bộ BB đạt khi còn thiếu bằng chứng.

Kết thúc bằng link nhánh/PR, SHA, bảng **đã xong / còn lỗi / bị chặn** cho từng #7–#11 và No13, số test thực chạy cùng giới hạn, kết quả ghép thử A+C và danh sách việc cần A review.
