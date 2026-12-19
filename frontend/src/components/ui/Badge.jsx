const PRIORITY = {
  low: { label: 'Rendah', cls: 'badge-ghost' },
  medium: { label: 'Sedang', cls: 'badge-info' },
  high: { label: 'Tinggi', cls: 'badge-warning' },
  urgent: { label: 'Mendesak', cls: 'badge-error' },
};

// eslint-disable-next-line react-refresh/only-export-components
export const PRIORITY_OPTIONS = Object.entries(PRIORITY).map(([value, { label }]) => ({ value, label }));

export function PriorityBadge({ priority }) {
  const { label, cls } = PRIORITY[priority] || PRIORITY.medium;
  return <span className={`badge badge-sm ${cls}`}>{label}</span>;
}
