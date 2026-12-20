import { Component, Input, ChangeDetectionStrategy } from '@angular/core';
import { OtherInfo } from 'src/models/other-info.model';

@Component({
    selector: 'app-collection-banner',
    templateUrl: './collection-banner.component.html',
    styleUrls: ['./collection-banner.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class CollectionBannerComponent {
 @Input({required:true}) categories!: OtherInfo<any>[];
 get top4(){
    return this.categories.slice(0,4);
 }
}
