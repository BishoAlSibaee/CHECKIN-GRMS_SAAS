import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { ShowFullImageComponent } from './show-full-image.component';

describe('ShowFullImageComponent', () => {
  let component: ShowFullImageComponent;
  let fixture: ComponentFixture<ShowFullImageComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ ShowFullImageComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(ShowFullImageComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
