import { Component, Input, ChangeDetectionStrategy } from '@angular/core';
import { Product } from 'src/models/Product';

@Component({
    selector: 'app-tags',
    templateUrl: './tags.component.html',
    styleUrls: ['./tags.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class TagsComponent {
  @Input() product?: Product;
}
