import { Component, EventEmitter, Input, Output, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-list-icon',
    templateUrl: './list-icon.component.html',
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class ListIconComponent {
  @Input({ required: true }) name!: string;
  @Input({ required: true }) color!: string;
  @Output() iconClick = new EventEmitter<any>();
}
