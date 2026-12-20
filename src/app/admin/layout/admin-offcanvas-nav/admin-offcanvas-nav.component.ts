import {
  Component,
  EventEmitter,
  Input,
  OnDestroy,
  Output,
  ChangeDetectionStrategy
} from '@angular/core';
import { NavigationEnd, Router } from '@angular/router';
import { Subscription } from 'rxjs';
import { Company } from 'src/models/Company';
import { IMenuGroup } from '../menu.model';

@Component({
    selector: 'app-admin-offcanvas-nav',
    templateUrl: './admin-offcanvas-nav.component.html',
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class AdminOffcanvasNavComponent implements OnDestroy {
  @Input() menu: IMenuGroup[] = [];
  @Input() company?: Company;
  @Input() currentUrl = '';
  @Output() logout = new EventEmitter<void>();
  @Output() close = new EventEmitter<void>();

  private navSub?: Subscription;

  constructor(private router: Router) {
    this.navSub = this.router.events.subscribe((event) => {
      if (event instanceof NavigationEnd) this.close.emit();
    });
  }

  get storeUrl(): string {
    return '/' + (this.company?.Slug || this.company?.CompanyId);
  }

  ngOnDestroy(): void {
    this.navSub?.unsubscribe();
  }
}