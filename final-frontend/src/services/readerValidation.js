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
  const length = Array.from(value).length;
  if (length < 8 || length > 32 || new TextEncoder().encode(value).length > 72 || /\p{C}/u.test(value)) {
    return 'Mật khẩu từ 8 đến 32 ký tự.';
  }
  if (passwordRules(value).some(rule => !rule.valid)) return 'Mật khẩu phải có cả chữ và số.';
  return '';
}

export function readerErrors(form) {
  const errors = {};
  const name = String(form.name ?? '').trim(), email = String(form.email ?? '').trim();
  if (!name) errors.name = 'Hãy nhập họ và tên.';
  else if (Array.from(name).length > 100) errors.name = 'Không nhập quá 100 ký tự.';
  else if (/\p{C}/u.test(name)) errors.name = 'Họ và tên không hợp lệ.';
  if (!email) errors.email = 'Hãy nhập email.';
  else if (Array.from(email).length > 100) errors.email = 'Không nhập quá 100 ký tự.';
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.email = 'Email không đúng định dạng.';
  const password = passwordError(String(form.password ?? ''));
  if (password) errors.password = password;
  return errors;
}

export function readerAdminErrors(form, { edit = false } = {}) {
  const errors = { ...readerErrors(form) };
  const type = String(form.type ?? '');
  const code = String(form.user_code ?? '').trim();
  const description = String(form.description ?? '').trim();
  const password = String(form.password ?? '');

  if (!['1', '2'].includes(type)) errors.type = 'Hãy chọn phân loại.';
  if (!code) errors.user_code = 'Hãy nhập ID.';
  else if (!/^[a-zA-Z0-9]{1,10}$/.test(code)) {
    errors.user_code = 'Chỉ nhập không quá 10 ký tự chữ hoặc số tiếng Anh.';
  }
  if (!description) errors.description = 'Hãy nhập mô tả chi tiết.';
  else if (Array.from(description).length > 1000) errors.description = 'Không nhập quá 1000 ký tự.';

  if (edit && password === '') delete errors.password;
  if (!edit && password === '') errors.password = 'Hãy nhập mật khẩu ban đầu.';
  return errors;
}

export function profilePasswordErrors(values) {
  const errors = {};
  const current = String(values.current_password ?? '');
  const password = String(values.password ?? '');
  const confirmation = String(values.password_confirmation ?? '');

  if (!current) errors.current_password = 'Hãy nhập mật khẩu hiện tại.';
  if (!password) errors.password = 'Hãy nhập mật khẩu mới.';
  else {
    const length = Array.from(password).length;
    if (length < 8 || length > 32 || new TextEncoder().encode(password).length > 72 || /\p{C}/u.test(password)) {
      errors.password = 'Mật khẩu từ 8 đến 32 ký tự.';
    } else if (!/\p{L}/u.test(password) || !/\p{Nd}/u.test(password)) {
      errors.password = 'Mật khẩu phải có cả chữ và số.';
    }
  }
  if (!errors.password && current && password === current) {
    errors.password = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
  }
  if (!confirmation) errors.password_confirmation = 'Hãy nhập lại mật khẩu mới.';
  else if (confirmation !== password) errors.password_confirmation = 'Mật khẩu nhập lại không khớp.';
  return errors;
}

export function avatarError(file) {
  if (file.size > 2 * 1024 * 1024) return 'Avatar không vượt quá 2MB.';
  if (!/\.(jpe?g|png|gif)$/i.test(file.name) || !['image/jpeg', 'image/png', 'image/gif'].includes(file.type)) {
    return 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.';
  }
  return '';
}
