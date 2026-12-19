export function FormError({ message }) {
  if (!message) return null;
  return (
    <div role="alert" className="alert alert-error alert-soft text-sm">
      <span>{message}</span>
    </div>
  );
}
