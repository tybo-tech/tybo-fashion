import { Component, EventEmitter, Output, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-float-add',
    templateUrl: './float-add.component.html',
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class FloatAddComponent {
@Output() add = new EventEmitter<any>();
}
