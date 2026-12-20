import { Component, EventEmitter, Input, Output, ChangeDetectionStrategy } from '@angular/core';
import { Company } from 'src/models/Company';

@Component({
    selector: 'app-admin-topbar',
    templateUrl: './admin-topbar.component.html',
    styleUrls: ['./admin-topbar.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class AdminTopbarComponent {
  @Input() company?: Company;
  @Output() logout = new EventEmitter<void>();

  get storeUrl(): string {
    return '/' + (this.company?.Slug || this.company?.CompanyId);
  }
}
