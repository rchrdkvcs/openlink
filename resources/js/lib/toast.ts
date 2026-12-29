import { toast as sonner } from 'vue-sonner';

type ToastTone = 'default' | 'success' | 'danger';

type ToastInput = {
  title: string;
  description?: string;
  tone?: ToastTone;
  duration?: number;
  action?: { label: string; run: () => void };
};

const senders = { default: sonner, success: sonner.success, danger: sonner.error };

export function toast(input: ToastInput | string) {
  const {
    title,
    description,
    tone = 'default',
    duration,
    action,
  }: ToastInput = typeof input === 'string' ? { title: input } : input;

  return senders[tone](title, {
    description,
    duration,
    action: action && { label: action.label, onClick: action.run },
  });
}

function legacyCopy(value: string) {
  const field = document.createElement('textarea');
  field.value = value;
  field.setAttribute('readonly', '');
  field.style.position = 'fixed';
  field.style.opacity = '0';
  document.body.appendChild(field);
  field.select();
  const copied = document.execCommand('copy');
  field.remove();
  return copied;
}

export async function writeClipboard(value: string) {
  try {
    await navigator.clipboard.writeText(value);
    return true;
  } catch {
    try {
      return legacyCopy(value);
    } catch {
      return false;
    }
  }
}

export async function copyToClipboard(value: string, title = 'Copied to clipboard', fallbackTitle?: string) {
  if (await writeClipboard(value)) {
    toast({ title, description: value, tone: 'success', duration: 2500 });
    return true;
  }

  toast({
    title: fallbackTitle ?? 'Copy blocked by the browser',
    description: value,
    tone: fallbackTitle ? 'success' : 'danger',
    duration: 8000,
    action: { label: 'Copy', run: () => void copyToClipboard(value) },
  });
  return false;
}
