import { Component, EventEmitter, Output, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-trash',
    templateUrl: './trash.component.html',
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class TrashComponent {
  @Output() delete = new EventEmitter<any>();
}
