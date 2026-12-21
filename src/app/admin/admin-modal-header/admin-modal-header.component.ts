import { Component, EventEmitter, Input, Output, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-admin-modal-header',
    templateUrl: './admin-modal-header.component.html',
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class AdminModalHeaderComponent {
  @Input() title = '';
  @Input() show_x = true;
  @Output() onClose = new EventEmitter<any>();
}
