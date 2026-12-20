import { Component, EventEmitter, Input, Output, ChangeDetectionStrategy } from '@angular/core';

@Component({
    selector: 'app-list-bread',
    templateUrl: './list-bread.component.html',
    styleUrls: ['./list-bread.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class ListBreadComponent {
@Input() currentPage: string = '';
@Input() prevPage: string = '';
@Input() prevLink: string = '';
@Input() showDelete = false;
@Output() onDelete = new EventEmitter();

}
