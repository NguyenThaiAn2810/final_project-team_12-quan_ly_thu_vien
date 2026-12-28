import assert from 'node:assert/strict';
import { profilePasswordErrors } from '../final-frontend/src/services/readerValidation.js';

const cases = [
  [{ current_password: '', password: 'Changed123', password_confirmation: 'Changed123' }, 'current_password', 'Hãy nhập mật khẩu hiện tại.'],
  [{ current_password: 'Wrong123', password: 'Changed123', password_confirmation: 'Changed123' }, null, null],
  [{ current_password: 'Current123', password: '', password_confirmation: '' }, 'password', 'Hãy nhập mật khẩu mới.'],
  [{ current_password: 'Current123', password: 'a1', password_confirmation: 'a1' }, 'password', 'Mật khẩu từ 8 đến 32 ký tự.'],
  [{ current_password: 'Current123', password: '12345678', password_confirmation: '12345678' }, 'password', 'Mật khẩu phải có cả chữ và số.'],
  [{ current_password: 'Current123', password: 'Current123', password_confirmation: 'Current123' }, 'password', 'Mật khẩu mới phải khác mật khẩu hiện tại.'],
  [{ current_password: 'Current123', password: 'Changed123', password_confirmation: '' }, 'password_confirmation', 'Hãy nhập lại mật khẩu mới.'],
  [{ current_password: 'Current123', password: 'Changed123', password_confirmation: 'Other123' }, 'password_confirmation', 'Mật khẩu nhập lại không khớp.'],
  [{ current_password: 'Current123', password: 'ệ'.repeat(31)+'1', password_confirmation: 'ệ'.repeat(31)+'1' }, null, null],
  [{ current_password: 'Current123', password: 'ệ'.repeat(32)+'1', password_confirmation: 'ệ'.repeat(32)+'1' }, 'password', 'Mật khẩu từ 8 đến 32 ký tự.'],
];

for (const [input, field, message] of cases) {
  const errors = profilePasswordErrors(input);
  if (field === null) {
    assert.deepEqual(errors, {});
  } else {
    assert.equal(errors[field], message);
  }
}
console.log(`${cases.length} No16 validation cases: PASS`);
