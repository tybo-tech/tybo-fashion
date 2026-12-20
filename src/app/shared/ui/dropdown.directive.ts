import {
  AfterViewInit,
  Directive,
  ElementRef,
  HostListener,
  OnDestroy,
  inject,
} from '@angular/core';

/**
 * Dependency-free replacement for Bootstrap's dropdown plugin.
 *
 * Keeps Bootstrap's CSS (`.dropdown-menu.show`) while Bootstrap's JS bundle
 * is being removed. Outside clicks and Escape close the menu.
 *
 * Usage:
 *   <div class="dropdown" appDropdown>
 *     <button appDropdownToggle>Open</button>
 *     <ul class="dropdown-menu">...</ul>
 *   </div>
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

  ngAfterViewInit(): void {
    const el = this.host.nativeElement;
    this.menu = el.querySelector<HTMLElement>('.dropdown-menu') ?? undefined;
    this.toggle = el.querySelector<HTMLElement>('[appDropdownToggle]') ?? undefined;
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
    if (this.menu) this.menu.classList.toggle('show', open);
    if (this.toggle) this.toggle.setAttribute('aria-expanded', String(open));
  }
}