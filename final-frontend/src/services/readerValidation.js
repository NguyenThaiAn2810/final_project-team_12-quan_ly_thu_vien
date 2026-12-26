export function passwordRules(value) {
  const length = Array.from(value).length;
  return [
    { label: 'Từ 8 đến 32 ký tự', valid: length >= 8 && length <= 32 },
    { label: 'Có chữ cái', valid: /\p{L}/u.test(value) },
    { label: 'Có số', valid: /\p{Nd}/u.test(value) },
  ];
}

export function passwordError(value) {
  if (!value) return 'Hãy nhập mật khẩu.';
  if (passwordRules(value).some(rule => !rule.valid)) return 'Mật khẩu từ 8 đến 32 ký tự, có cả chữ và số.';
  if (new TextEncoder().encode(value).length > 72 || /\p{C}/u.test(value)) {
    return 'Mật khẩu tối đa 72 byte và không chứa ký tự điều khiển.';
  }
  return '';
}

export function readerErrors(form) {
  const errors = {};
  const name = form.name.trim(), email = form.email.trim();
  if (!name) errors.name = 'Hãy nhập họ và tên.';
  else if (Array.from(name).length > 100 || /\p{C}/u.test(name)) errors.name = 'Họ và tên không quá 100 ký tự và không chứa ký tự điều khiển.';
  if (!email) errors.email = 'Hãy nhập email.';
  else if (email.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.email = 'Email phải đúng định dạng và không quá 100 ký tự.';
  const password = passwordError(form.password);
  if (password) errors.password = password;
  return errors;
}

export function avatarError(file) {
  if (file.size > 2 * 1024 * 1024) return 'Avatar không vượt quá 2MB.';
  if (!/\.(jpe?g|png|gif)$/i.test(file.name) || !['image/jpeg', 'image/png', 'image/gif'].includes(file.type)) {
    return 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.';
  }
  return '';
}
