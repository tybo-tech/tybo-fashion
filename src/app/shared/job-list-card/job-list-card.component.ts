import { Component, HostBinding, HostListener, Input, ChangeDetectionStrategy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Router } from '@angular/router';

/**
 * Shared list-row card for admin jobs (no image identity — job number +
 * customer are the identity). Standalone, with defaults so it renders
 * meaningfully without any inputs. Navigation is delegated to the caller
 * via the optional `link` input; without it the card is a plain row.
 *
 * Named "job-list-card" (not "job-card") because the admin feature already
 * owns an unrelated app-job-card component.
 */
@Component({
    selector: 'app-job-list-card',
    templateUrl: './job-list-card.component.html',
    changeDetection: ChangeDetectionStrategy.Eager,
    host: {
        class:
          'flex min-h-[72px] cursor-pointer items-center justify-between gap-3 border-b border-[#f2f2f2] px-3 py-3.5 transition-colors hover:bg-[#fafafa] focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ink md:min-h-[76px] md:px-4 md:py-4',
    },
    imports: [CommonModule]
})
export class JobListCardComponent {
  @Input() jobNo = 'JOB1042';
  @Input() customerName = '—';
  @Input() status = 'Not started';
  @Input() startDate: any = '';
  @Input() dueDate: any = '';
  @Input() link = '';

  constructor(private router: Router) {}

  @HostBinding('attr.role')
  get role(): string | null {
    return this.link ? 'link' : null;
  }

  @HostBinding('attr.tabindex')
  get tabindex(): string | null {
    return this.link ? '0' : null;
  }

  @HostBinding('attr.aria-label')
  get ariaLabel(): string {
    return `Open job ${this.jobNo} for ${this.customerName}`;
  }

  @HostListener('click')
  onClick(): void {
    if (this.link) this.router.navigateByUrl(this.link);
  }

  @HostListener('keydown.enter')
  onEnter(): void {
    if (this.link) this.router.navigateByUrl(this.link);
  }

  get badgeClass(): string {
    const map: Record<string, string> = {
      'not started': 'border-border bg-background text-foreground',
      'in progress': 'border-[#bae6fd] bg-[#e0f2fe] text-[#075985]',
      'working on it': 'border-[#bae6fd] bg-[#e0f2fe] text-[#075985]',
      'completed': 'border-[#bbf7d0] bg-[#dcfce7] text-[#166534]',
      'complete': 'border-[#bbf7d0] bg-[#dcfce7] text-[#166534]',
      'done': 'border-[#bbf7d0] bg-[#dcfce7] text-[#166534]',
      'terminated': 'border-[#fecaca] bg-[#fee2e2] text-[#991b1b]',
      'stuck': 'border-[#fde68a] bg-[#fef3c7] text-[#92400e]',
      'paused': 'border-[#cbd5e1] bg-[#e2e8f0] text-[#334155]',
    };
    return map[(this.status || '').toLowerCase()] || 'border-border bg-background text-foreground';
  }

  // Chat-style presence dot on the icon avatar, colored by status.
  // Hidden for quiet statuses (not started / paused).
  get dotClass(): string {
    const map: Record<string, string> = {
      'in progress': 'bg-teal-400',
      'working on it': 'bg-teal-400',
      'completed': 'bg-green-500',
      'complete': 'bg-green-500',
      'done': 'bg-green-500',
      'stuck': 'bg-amber-500',
      'terminated': 'bg-red-500',
      'paused': 'bg-slate-400',
    };
    return map[(this.status || '').toLowerCase()] || '';
  }
}
