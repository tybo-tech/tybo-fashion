import {
  AfterViewInit,
  Directive,
  ElementRef,
  HostListener,
  OnDestroy,
  inject,
} from '@angular/core';

/**
 * Dependency-free dropdown (no Bootstrap JS or CSS required).
 *
 * The menu and its items get Tailwind utilities from this directive, so
 * templates only need the structural hooks:
 *
 *   <div appDropdown>
 *     <button appDropdownToggle>Open</button>
 *     <ul appDropdownMenu>
 *       <li><a class="dropdown-item">Item</a></li>
 *     </ul>
 *   </div>
 *
 * Outside clicks and Escape close the menu.
 */
@Directive({
  selector: '[appDropdown]',
  standalone: true,
})
export class DropdownDirective implements AfterViewInit, OnDestroy {
  private host = inject<ElementRef<HTMLElement>>(ElementRef);
  private menu?: HTMLElement;
  private toggle?: HTMLElement;
  private isOpen = false;

  private static readonly MENU_CLASSES = [
    'absolute', 'right-0', 'z-50', 'mt-1', 'min-w-40', 'rounded-md',
    'border', 'border-border', 'bg-surface', 'p-1', 'shadow-panel', 'hidden',
  ];
  private static readonly ITEM_CLASSES = [
    'block', 'w-full', 'rounded', 'px-3', 'py-2', 'text-left', 'text-sm',
    'text-foreground', 'no-underline', 'hover:bg-background',
  ];

  ngAfterViewInit(): void {
    const el = this.host.nativeElement;
    this.menu =
      el.querySelector<HTMLElement>('[appDropdownMenu], .dropdown-menu') ?? undefined;
    this.toggle =
      el.querySelector<HTMLElement>('[appDropdownToggle]') ?? undefined;

    if (this.menu) {
      this.menu.classList.add(...DropdownDirective.MENU_CLASSES);
      this.menu
        .querySelectorAll<HTMLElement>('.dropdown-item')
        .forEach((item) => item.classList.add(...DropdownDirective.ITEM_CLASSES));
      this.menu
        .querySelectorAll<HTMLElement>('.dropdown-divider')
        .forEach((divider) => divider.classList.add('my-1', 'border-border'));
    }

    document.addEventListener('click', this.onDocumentClick);
  }

  ngOnDestroy(): void {
    document.removeEventListener('click', this.onDocumentClick);
  }

  @HostListener('click', ['$event'])
  onClick(event: MouseEvent): void {
    const target = event.target as HTMLElement | null;
    if (!target) return;
    if (this.toggle && this.toggle.contains(target)) {
      event.preventDefault();
      this.setOpen(!this.isOpen);
    } else if (target.closest('.dropdown-item')) {
      this.setOpen(false);
    }
  }

  @HostListener('document:keydown.escape')
  onEscape(): void {
    this.setOpen(false);
  }

  private onDocumentClick = (event: MouseEvent): void => {
    if (!this.host.nativeElement.contains(event.target as Node)) {
      this.setOpen(false);
    }
  };

  private setOpen(open: boolean): void {
    this.isOpen = open;
    if (this.menu) this.menu.classList.toggle('hidden', !open);
    if (this.toggle) this.toggle.setAttribute('aria-expanded', String(open));
  }
}
