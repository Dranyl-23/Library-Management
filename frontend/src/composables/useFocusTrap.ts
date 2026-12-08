import { nextTick, onBeforeUnmount, watch, type Ref } from 'vue';

let activeScrollLocks = 0;
let previousBodyOverflow = '';

const FOCUSABLE_SELECTOR = [
  'a[href]',
  'button:not([disabled])',
  'textarea:not([disabled])',
  'input:not([disabled]):not([type="hidden"])',
  'select:not([disabled])',
  '[tabindex]:not([tabindex="-1"])',
].join(', ');

export function useFocusTrap(
  containerRef: Ref<HTMLElement | null>,
  isOpen: () => boolean
) {
  let previouslyFocused: HTMLElement | null = null;
  let locked = false;

  function lockScroll() {
    if (locked || typeof document === 'undefined') return;
    if (activeScrollLocks === 0) {
      previousBodyOverflow = document.body.style.overflow;
      document.body.style.overflow = 'hidden';
    }
    activeScrollLocks += 1;
    locked = true;
  }

  function unlockScroll() {
    if (!locked || typeof document === 'undefined') return;
    activeScrollLocks = Math.max(0, activeScrollLocks - 1);
    if (activeScrollLocks === 0) {
      document.body.style.overflow = previousBodyOverflow;
    }
    locked = false;
  }

  function handleKeydown(event: KeyboardEvent) {
    if (event.key !== 'Tab' || !isOpen() || !containerRef.value) return;

    const focusables = Array.from(
      containerRef.value.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR)
    ).filter((el) => el.offsetParent !== null || el === document.activeElement);

    if (!focusables.length) {
      event.preventDefault();
      containerRef.value.focus({ preventScroll: true });
      return;
    }

    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    const active = document.activeElement as HTMLElement | null;

    if (event.shiftKey) {
      if (!active || active === first || !containerRef.value.contains(active)) {
        event.preventDefault();
        last.focus({ preventScroll: true });
      }
    } else if (!active || active === last || !containerRef.value.contains(active)) {
      event.preventDefault();
      first.focus({ preventScroll: true });
    }
  }

  function restoreFocus() {
    if (previouslyFocused && typeof previouslyFocused.focus === 'function') {
      previouslyFocused.focus({ preventScroll: true });
    }
    previouslyFocused = null;
  }

  watch(
    isOpen,
    async (open) => {
      if (open) {
        previouslyFocused =
          typeof document !== 'undefined' ? (document.activeElement as HTMLElement | null) : null;
        lockScroll();
        await nextTick();
        const autoFocusTarget = containerRef.value?.querySelector<HTMLElement>(
          '[data-autofocus]:not([disabled])'
        );
        (autoFocusTarget ?? containerRef.value)?.focus({ preventScroll: true });
      } else {
        unlockScroll();
        restoreFocus();
      }
    },
    { immediate: true }
  );

  onBeforeUnmount(() => {
    unlockScroll();
  });

  return {
    handleKeydown,
  };
}
