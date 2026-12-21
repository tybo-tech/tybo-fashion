import { Component, Input, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-input-error',
    templateUrl: './input-error.component.html',
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class InputErrorComponent {
@Input() errors: any = {};
@Input() key = '';
}
