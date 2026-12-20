import { Component, Input, ChangeDetectionStrategy } from '@angular/core';
import { Job } from 'src/models/job.model';

@Component({
    selector: 'app-order-total',
    templateUrl: './order-total.component.html',
    styleUrls: ['./order-total.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class OrderTotalComponent {
  @Input() job?: Job;
}
