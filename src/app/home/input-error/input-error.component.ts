import { Component, Input, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-input-error',
    templateUrl: './input-error.component.html',
    styleUrls: ['./input-error.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class InputErrorComponent {
@Input() errors: any = {};
@Input() key = '';
}
