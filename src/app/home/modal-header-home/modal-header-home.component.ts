import { Component, EventEmitter, Input, Output, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-modal-header-home',
    templateUrl: './modal-header-home.component.html',
    styleUrls: ['./modal-header-home.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class ModalHeaderHomeComponent {
  @Input() title = '';
  @Input() show_x = true;
  @Output() onClose = new EventEmitter<any>();
}
