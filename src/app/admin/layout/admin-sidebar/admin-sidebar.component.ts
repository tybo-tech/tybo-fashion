import { Component, EventEmitter, Input, Output, ChangeDetectionStrategy } from '@angular/core';
import { IMenuGroup } from '../menu.model';

@Component({
    selector: 'app-admin-sidebar',
    templateUrl: './admin-sidebar.component.html',
    styleUrls: ['./admin-sidebar.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class AdminSidebarComponent {
  @Input() menu: IMenuGroup[] = [];
  @Input() currentUrl = '';
  @Output() logout = new EventEmitter<void>();
}
