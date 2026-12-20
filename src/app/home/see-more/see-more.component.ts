import { Component, Input, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-see-more',
    templateUrl: './see-more.component.html',
    styleUrls: ['./see-more.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class SeeMoreComponent {
@Input() url ='/home/products'
}
