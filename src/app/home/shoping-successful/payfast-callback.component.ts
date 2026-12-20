import { Component, ChangeDetectionStrategy } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { Constants } from 'src/constants/Constants';
import { Job } from 'src/models/job.model';
import { JobService } from 'src/services/job.service';
import { UserService } from 'src/services/user.service';

@Component({
    selector: 'app-payfast-callback',
    templateUrl: './payfast-callback.component.html',
    styleUrls: ['./payfast-callback.component.scss'],
    changeDetection: ChangeDetectionStrategy.Eager,
    standalone: false
})
export class PaymentCallBackComponent {
  // payfast-callback
  job?: Job;
  constructor(
    private activatedRoute: ActivatedRoute,
    private userService: UserService,
    private router: Router,
    private jobService: JobService
  ) {
    this.activatedRoute.params.subscribe((r) => {
      this.getOrder(r['id']);
    });
  }
  getOrder(id: string) {
    this.userService.draft_order(id).subscribe((res) => {
      if (res && res.UserId && res.Metadata && res.Metadata.DraftOrder) {
        const companyId = res.Metadata.DraftOrder.CompanyId;
        // Never mark a payment as paid here: the PayFast ITN is the only
        // trusted confirmation, and place-order reconciles it.
        const order: Job = { ...res.Metadata.DraftOrder };
        this.jobService.place_order(order);
        res.Metadata.DraftOrder = undefined;
        res.Metadata.DraftOrderId = undefined;
        this.userService.save(res).subscribe((res) => {
          if (res && res.UserId) {
            this.userService.updateUserState(res);
          }
        });
        this.router.navigate(['/', companyId]);
      }
    });
  }
  get invoice() {
    return Constants.PrintInvoice + this.job?.JobId;
  }
}
