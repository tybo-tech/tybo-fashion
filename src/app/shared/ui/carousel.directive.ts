import {
  AfterViewChecked,
  AfterViewInit,
  Directive,
  ElementRef,
  HostListener,
  Input,
  OnDestroy,
  inject,
} from '@angular/core';

/**
 * Dependency-free replacement for Bootstrap's carousel plugin.
 *
 * Reuses Bootstrap's carousel CSS (`.carousel-item.active`) while Bootstrap's
 * JS bundle is being removed. Auto-advances, honors prev/next controls
 * (`[data-bs-slide]`), pauses on hover and reacts when the slide list changes
 * after the initial render (async data).
 *
 * Usage:
 *   <div class="carousel slide" appCarousel [interval]="4000">
 *     <div class="carousel-inner"> ...carousel-item... </div>
 *     <button data-bs-slide="prev">...</button>
 *     <button data-bs-slide="next">...</button>
 *   </div>
 */
@Directive({
  selector: '[appCarousel]',
  standalone: true,
})
export class CarouselDirective implements AfterViewInit, AfterViewChecked, OnDestroy {
  @Input() interval = 4000;

  private host = inject<ElementRef<HTMLElement>>(ElementRef);
  private items: HTMLElement[] = [];
  private index = 0;
  private timer?: ReturnType<typeof setInterval>;
  private paused = false;

  ngAfterViewInit(): void {
    this.sync();
    this.start();
  }

  ngAfterViewChecked(): void {
    const count = this.host.nativeElement.querySelectorAll('.carousel-item').length;
    if (count !== this.items.length) {
      this.sync();
      this.start();
    }
  }

  ngOnDestroy(): void {
    this.stop();
  }

  @HostListener('click', ['$event'])
  onClick(event: MouseEvent): void {
    const control = (event.target as HTMLElement | null)?.closest('[data-bs-slide]');
    if (!control) return;
    event.preventDefault();
    const direction = control.getAttribute('data-bs-slide');
    if (direction === 'prev') this.prev();
    if (direction === 'next') this.next();
  }

  @HostListener('mouseenter')
  onEnter(): void {
    this.paused = true;
  }

  @HostListener('mouseleave')
  onLeave(): void {
    this.paused = false;
  }

  private sync(): void {
    this.items = Array.from(
      this.host.nativeElement.querySelectorAll<HTMLElement>('.carousel-item')
    );
    if (this.index >= this.items.length) this.index = 0;
    this.render();
  }

  private render(): void {
    this.items.forEach((item, i) => item.classList.toggle('active', i === this.index));
  }

  private start(): void {
    this.stop();
    if (this.items.length <= 1) return;
    this.timer = setInterval(() => {
      if (!this.paused) this.next();
    }, Math.max(1000, this.interval));
  }

  private stop(): void {
    if (this.timer) clearInterval(this.timer);
    this.timer = undefined;
  }

  private next(): void {
    if (!this.items.length) return;
    this.index = (this.index + 1) % this.items.length;
    this.render();
  }

  private prev(): void {
    if (!this.items.length) return;
    this.index = (this.index - 1 + this.items.length) % this.items.length;
    this.render();
  }
}