import { Inbox } from 'lucide-react';

export function EmptyState({ icon: Icon = Inbox, title, description, action }) {
  return (
    <div className="flex flex-col items-center gap-3 rounded-box border border-dashed border-base-300 bg-base-100 px-6 py-12 text-center">
      <span className="flex h-12 w-12 items-center justify-center rounded-full bg-base-200 text-base-content/60">
        <Icon className="h-6 w-6" aria-hidden="true" />
      </span>
      <h3 className="font-display text-lg font-extrabold">{title}</h3>
      {description && <p className="max-w-sm text-sm text-base-content/70">{description}</p>}
      {action}
    </div>
  );
}
