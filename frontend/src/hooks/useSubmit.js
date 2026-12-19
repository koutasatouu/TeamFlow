import { useState } from 'react';

/** Mengubah { field: ['pesan'] } dari respons 422 menjadi { field: 'pesan' }. */
function firstMessages(errors) {
  return Object.fromEntries(Object.entries(errors || {}).map(([k, v]) => [k, v?.[0] || '']));
}

/**
 * Membungkus aksi tulis (POST/PATCH/DELETE) untuk form.
 * Mengembalikan { submit, loading, errors, message }; submit() mengembalikan true bila berhasil.
 */
export function useSubmit(action) {
  const [state, setState] = useState({ loading: false, errors: {}, message: '' });

  const submit = async (event) => {
    event?.preventDefault();
    setState({ loading: true, errors: {}, message: '' });
    try {
      await action();
      setState({ loading: false, errors: {}, message: '' });
      return true;
    } catch (error) {
      setState({
        loading: false,
        errors: firstMessages(error.errors),
        message: error.errors ? 'Periksa isian yang ditandai.' : error.message,
      });
      return false;
    }
  };

  return { submit, ...state };
}
