/** Pembungkus isi halaman: judul, deskripsi, tombol aksi, lalu konten. */
export function PageContainer({ title, description, actions, breadcrumb, children }) {
  return (
    <div className="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
      {breadcrumb && <div className="mb-2 text-sm text-base-content/60">{breadcrumb}</div>}
      <header className="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0">
          <h1 className="font-display text-2xl font-extrabold sm:text-3xl">{title}</h1>
          {description && <p className="mt-1 text-sm text-base-content/70">{description}</p>}
        </div>
        {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
      </header>
      {children}
    </div>
  );
}
