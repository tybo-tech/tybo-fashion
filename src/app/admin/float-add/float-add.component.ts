import { Component, EventEmitter, Output, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-float-add',
    templateUrl: './float-add.component.html',
    styleUrls: ['./float-add.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class FloatAddComponent {
@Output() add = new EventEmitter<any>();
}
