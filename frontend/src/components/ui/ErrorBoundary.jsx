import { Component } from 'react';
import { AlertTriangle, RotateCcw } from 'lucide-react';
import { Button } from './Button';

/**
 * Menangkap error React tak terduga agar pengguna melihat halaman cadangan
 * yang ramah, bukan layar putih.
 */
export class ErrorBoundary extends Component {
  constructor(props) {
    super(props);
    this.state = { hasError: false, errorMessage: '' };
  }

  static getDerivedStateFromError(error) {
    return {
      hasError: true,
      errorMessage: error?.message || 'Terjadi kesalahan yang tidak terduga.',
    };
  }

  componentDidCatch(error, info) {
    if (import.meta.env.DEV) {
      console.error('ErrorBoundary menangkap galat:', error, info);
    }
  }

  handleReload = () => {
    window.location.reload();
  };

  handleGoHome = () => {
    this.setState({ hasError: false, errorMessage: '' });
    window.location.assign('/projects');
  };

  render() {
    if (this.state.hasError) {
      return (
        <main className="flex min-h-dvh items-center justify-center bg-base-200 p-6">
          <div
            role="alert"
            className="w-full max-w-md space-y-4 rounded-box border border-base-300 bg-base-100 p-6 text-center shadow-sm"
          >
            <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-error/10 text-error">
              <AlertTriangle className="h-6 w-6" aria-hidden="true" />
            </div>
            <div className="space-y-1.5">
              <h1 className="font-display text-xl font-extrabold">Terjadi kesalahan pada tampilan</h1>
              <p className="text-sm text-base-content/70">
                Halaman mengalami gangguan tak terduga. Muat ulang halaman atau kembali ke daftar project.
              </p>
            </div>
            <div className="flex flex-wrap justify-center gap-2 pt-2">
              <Button icon={RotateCcw} onClick={this.handleReload}>
                Muat ulang halaman
              </Button>
              <Button variant="outline" onClick={this.handleGoHome}>
                Ke daftar project
              </Button>
            </div>
          </div>
        </main>
      );
    }

    return this.props.children;
  }
}
